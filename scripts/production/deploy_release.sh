#!/usr/bin/env bash
# Executado SOMENTE via SSH na VPS; recebe o GITHUB_TOKEN na primeira linha de stdin.
set -Eeuo pipefail
umask 077

TAG="${1:?Tag SHA obrigatoria}"
ACTOR="${2:?Usuario GitHub obrigatorio}"
[[ "$TAG" =~ ^[0-9a-f]{40}$ ]] || { echo 'SHA invalido' >&2; exit 1; }
[[ "$ACTOR" =~ ^[A-Za-z0-9-]+$ ]] || { echo 'Usuario GHCR invalido' >&2; exit 1; }

PROJECT_DIR=/var/www/sos-mecanica
DEPLOY_DIR=/home/mateus/deploy/sosmecanica
RELEASE="$DEPLOY_DIR/releases/$TAG"
NOVO="$RELEASE/compose.prod.yml"
ROLLBACK="$RELEASE/rollback.compose.yml"
APP_REPO=ghcr.io/mateus-santos/sosmecanica-app
WEB_REPO=ghcr.io/mateus-santos/sosmecanica-web

# Um lock global pode ser compartilhado pelos proximos projetos da VPS.
mkdir -p /home/mateus/deploy
exec 9>/home/mateus/deploy/.docker-release-global.lock
flock -w 180 9 || { echo 'Outro deploy em andamento na VPS.' >&2; exit 1; }

# O token nao aparece em argumentos, em logs ou na configuracao Docker permanente.
IFS= read -r GHCR_TOKEN || { echo 'Token ausente' >&2; exit 1; }
[[ -n "$GHCR_TOKEN" ]] || { echo 'Token vazio' >&2; exit 1; }
DOCKER_CFG="$(mktemp -d)"
BACKUP_LOG=''
cleanup() {
  rm -rf -- "$DOCKER_CFG"
  [[ -z "$BACKUP_LOG" ]] || rm -f -- "$BACKUP_LOG"
}
trap cleanup EXIT

printf '%s' "$GHCR_TOKEN" | docker --config "$DOCKER_CFG" login ghcr.io \
  --username "$ACTOR" --password-stdin >/dev/null
unset GHCR_TOKEN

printf '%s\n' '========== 1. VERIFICACOES SEM ALTERACOES =========='
test -f "$PROJECT_DIR/.env"
test -d "$PROJECT_DIR/storage"
test -f "$NOVO"
test -f "$RELEASE/database_release.sh"
test -f "$RELEASE/backup_release.sh"
test -f "$RELEASE/storage_release.sh"
test -f "$RELEASE/mysql_restore_check.sh"
test -f "$RELEASE/preflight_l02c.php"
test -f "$RELEASE/ensaio_schema_release.sh"
test -f "$RELEASE/verificar_migrations_release.php"
docker network inspect sos-mecanica_sail >/dev/null
test "$(docker inspect -f '{{.State.Health.Status}}' sos-mecanica-mysql-1)" = healthy
test "$(docker inspect -f '{{.State.Health.Status}}' sosmecanica-prod-web-1)" = healthy
test "$(docker inspect -f '{{.State.Status}}' sosmecanica-prod-app-1)" = running

APP_ATUAL="$(docker inspect -f '{{.Config.Image}}' sosmecanica-prod-app-1)"
WEB_ATUAL="$(docker inspect -f '{{.Config.Image}}' sosmecanica-prod-web-1)"
case "$APP_ATUAL" in sosmecanica-app:*) ;; *) echo 'Imagem APP atual inesperada' >&2; exit 1 ;; esac
TAG_ANTIGA="${APP_ATUAL#sosmecanica-app:}"
[[ "$WEB_ATUAL" == "sosmecanica-web:$TAG_ANTIGA" ]] || { echo 'Tags atuais diferentes' >&2; exit 1; }

COMPOSE_ANTIGO="$(docker inspect -f '{{ index .Config.Labels "com.docker.compose.project.config_files" }}' sosmecanica-prod-web-1)"
case "$COMPOSE_ANTIGO" in /*) ;; *) echo 'Caminho do Compose anterior inesperado' >&2; exit 1 ;; esac
case "$COMPOSE_ANTIGO" in *,*) echo 'Mais de um Compose anterior: revisar manualmente' >&2; exit 1 ;; esac
test -f "$COMPOSE_ANTIGO"
cp -p "$COMPOSE_ANTIGO" "$ROLLBACK"

SOS_IMAGE_TAG="$TAG" docker compose --project-directory "$PROJECT_DIR" \
  -f "$NOVO" config --quiet

echo '========== 1B. PREFLIGHT L02C/NFE NO BANCO REAL (SOMENTE SELECT) =========='
# Consulta usando o APP ATUAL; se falhar, nenhuma imagem e trocada.
docker exec -i sosmecanica-prod-app-1 php < "$RELEASE/preflight_l02c.php"

echo '========== 2. BACKUP + RESTAURACAO DE ENSAIO ANTES DO CORTE =========='
BACKUP_LOG="$(mktemp)"
bash "$RELEASE/backup_release.sh" "$TAG" | tee "$BACKUP_LOG"
[[ "$(grep -c '^BACKUP VALIDADO: ' "$BACKUP_LOG")" == 1 ]] || {
  echo 'Dump do gate de backup nao identificado unicamente.' >&2; exit 1;
}
DUMP="$(sed -n 's/^BACKUP VALIDADO: //p' "$BACKUP_LOG")"
case "$DUMP" in
  "$HOME/backups/jaime-predeploy-${TAG}-"*.sql.gz) ;;
  *) echo 'Arquivo de backup fora do padrao esperado.' >&2; exit 1 ;;
esac
[[ -s "$DUMP" && ! -L "$DUMP" ]] || { echo 'Backup SQL ausente.' >&2; exit 1; }

echo '========== 3. BAIXANDO SOMENTE CAMADAS NOVAS =========='
# O registro pode ser privado. Credencial e mantida apenas ate o final do script.
docker --config "$DOCKER_CFG" pull "$APP_REPO:$TAG"
docker --config "$DOCKER_CFG" pull "$WEB_REPO:$TAG"
# Mantemos nomes locais compativeis com compose.prod.yml e o rollback existente.
docker tag "$APP_REPO:$TAG" "sosmecanica-app:$TAG"
docker tag "$WEB_REPO:$TAG" "sosmecanica-web:$TAG"
docker image inspect "sosmecanica-app:$TAG" "sosmecanica-web:$TAG" >/dev/null
# Gate antes do corte: nao iniciar release que nao converta JPEG/PNG/WebP.
docker run --rm --network none --read-only --cap-drop ALL \
  --security-opt no-new-privileges \
  --tmpfs /tmp:rw,nosuid,nodev,size=16m \
  --entrypoint php "sosmecanica-app:$TAG" \
  /var/www/html/scripts/production/verificar_imagens.php

INICIOU=0
MIGRATION_PRECUT_INICIADA=0
recuperar() {
  CODIGO=$?
  trap - ERR
  if [[ "$MIGRATION_PRECUT_INICIADA" == 1 ]]; then
    echo 'AVISO: uma migration aditiva pode ter sido aplicada; nao reverter schema automaticamente.' >&2
  fi
  if [[ "$INICIOU" == 1 ]]; then
    echo 'Falha durante o corte: tentando restaurar imagens anteriores...' >&2
    echo 'ATENCAO: rollback da imagem NAO reverte migrations no MySQL.' >&2
    if SOS_IMAGE_TAG="$TAG_ANTIGA" docker compose --project-directory "$PROJECT_DIR" \
        -f "$ROLLBACK" up -d --wait --wait-timeout 120 \
        --no-deps --no-build --pull never --force-recreate app web \
      && curl -fsS --max-time 20 \
        --resolve jaimeautomotivo.com.br:443:127.0.0.1 \
        https://jaimeautomotivo.com.br/up -o /dev/null; then
      echo 'ROLLBACK confirmado.' >&2
    else
      echo 'ALERTA: rollback nao confirmado. Intervencao manual obrigatoria.' >&2
    fi
  fi
  exit "$CODIGO"
}
trap recuperar ERR

echo '========== 4. ENSAIO COM DUMP REAL EM MYSQL DESCARTAVEL =========='
bash "$RELEASE/ensaio_schema_release.sh" "$TAG" "$DUMP"

echo '========== 5. MIGRATIONS ADITIVAS ANTES DA TROCA DE IMAGENS =========='
# A aplicacao antiga continua atendendo com colunas nullable/tabelas novas.
MIGRATION_PRECUT_INICIADA=1
bash "$RELEASE/database_release.sh" precut "$TAG"

echo '========== 6. ATUALIZANDO APENAS APP E WEB =========='
INICIOU=1
SOS_IMAGE_TAG="$TAG" docker compose --project-directory "$PROJECT_DIR" \
  -f "$NOVO" up -d --wait --wait-timeout 120 \
  --no-deps --no-build --pull never --force-recreate app web

echo '========== 7. TESTES HTTPS =========='
curl -fsS --max-time 20 \
  --resolve jaimeautomotivo.com.br:443:127.0.0.1 \
  https://jaimeautomotivo.com.br/up -o /dev/null
curl -fsS --max-time 20 \
  --resolve jaimeautomotivo.com.br:443:127.0.0.1 \
  https://jaimeautomotivo.com.br/login -o /dev/null

trap - ERR
echo "DEPLOY APROVADO: $TAG"
echo "TAG ANTERIOR: $TAG_ANTIGA"
docker ps --filter name=sosmecanica-prod- --format 'table {{.Names}}\t{{.Status}}'
