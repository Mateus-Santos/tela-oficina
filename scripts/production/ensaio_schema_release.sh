#!/usr/bin/env bash
# Restaura dump real em MySQL descartavel numa rede Docker INTERNA sem portas,
# e executa no clone as migrations da imagem nova. NAO conecta no MySQL da VPS.
set -Eeuo pipefail
umask 077
TAG="${1:?SHA release obrigatorio}"
DUMP="${2:?Dump backup validado obrigatorio}"
[[ "$TAG" =~ ^[0-9a-f]{40}$ ]] || { echo 'SHA invalido' >&2; exit 2; }
case "$DUMP" in
  "$HOME/backups/jaime-predeploy-${TAG}-"*.sql.gz) ;;
  *) echo 'Dump fora do diretorio/padrao da release' >&2; exit 2 ;;
esac
[[ -f "$DUMP" && -s "$DUMP" && ! -L "$DUMP" ]] || exit 2
gzip -t -- "$DUMP"
PROJECT=/var/www/sos-mecanica
[[ -f "$PROJECT/.env" ]] || { echo 'Env de producao ausente' >&2; exit 2; }
IMAGE="sosmecanica-app:$TAG"
docker image inspect "$IMAGE" mysql:8.4 >/dev/null
PASSWORD="$(openssl rand -hex 32)"
SUFFIX="$(date -u +%s)-$$"
NETWORK="sos-release-ensaio-${SUFFIX}"
DB="sos-release-mysql-${SUFFIX}"
NETWORK_CREATED=0
DB_STARTED=0
cleanup() {
  rc=$?
  trap - EXIT
  if (( DB_STARTED )); then docker rm -f -v "$DB" >/dev/null 2>&1 || true; fi
  if (( NETWORK_CREATED )); then docker network rm "$NETWORK" >/dev/null 2>&1 || true; fi
  unset PASSWORD
  exit "$rc"
}
trap cleanup EXIT

echo '===== ENSAIO ISOLADO DE MIGRATION / DUMP REAL ====='
docker network create --internal "$NETWORK" >/dev/null
NETWORK_CREATED=1
docker run -d --rm --name "$DB" --network "$NETWORK" --cpus=1 --memory=1536m \
  --security-opt no-new-privileges \
  -e "MYSQL_ROOT_PASSWORD=$PASSWORD" -e MYSQL_DATABASE=jaime_automotivo \
  mysql:8.4 >/dev/null
DB_STARTED=1
BOOTSTRAP=0
READY=0
for ((i=1;i<=90;i++)); do
  if docker logs "$DB" 2>&1 | grep -Fq 'MySQL init process done. Ready for start up.'; then BOOTSTRAP=1; fi
  if ((BOOTSTRAP)) && docker exec -e "MYSQL_PWD=$PASSWORD" "$DB" mysql -uroot -N -e 'SELECT 1' >/dev/null 2>&1; then
    READY=1; break
  fi
  [[ "$(docker inspect -f '{{.State.Running}}' "$DB")" == true ]] || { echo 'MySQL efemero encerrou' >&2; exit 1; }
  sleep 2
done
((READY)) || { echo 'MySQL isolado indisponivel' >&2; exit 1; }

gzip -cd -- "$DUMP" | timeout 900s docker exec -i -e "MYSQL_PWD=$PASSWORD" "$DB" \
  mysql -uroot --default-character-set=utf8mb4 jaime_automotivo >/dev/null

# Container efemero, rede INTERNA e sem volumes/portas de producao.
run_php() {
  docker run --rm --network "$NETWORK" --cpus=2 --memory=1024m \
    --security-opt no-new-privileges --cap-drop ALL \
    --env-file "$PROJECT/.env" \
    -e APP_ENV=production -e APP_DEBUG=false \
    -e DB_CONNECTION=mysql -e DB_HOST="$DB" -e DB_PORT=3306 \
    -e DB_DATABASE=jaime_automotivo -e DB_USERNAME=root -e "DB_PASSWORD=$PASSWORD" \
    -e DATABASE_URL= -e DB_URL= -e CACHE_STORE=array -e SESSION_DRIVER=array \
    -e QUEUE_CONNECTION=sync -e MAIL_MAILER=array \
    --entrypoint php "$IMAGE" "$@"
}
run_php /var/www/html/scripts/production/verificar_migrations_release.php antes
run_php artisan migrate --force --no-interaction
run_php /var/www/html/scripts/production/verificar_migrations_release.php depois
# Verificar que os registros de migracao nao foram corrompidos no clone.
TABLES="$(docker exec -e "MYSQL_PWD=$PASSWORD" "$DB" mysql -uroot -N -e \
  "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='jaime_automotivo' AND table_type='BASE TABLE'")"
[[ "$TABLES" =~ ^[0-9]+$ ]] && ((TABLES > 0)) || exit 1
echo "ENSAIO_SCHEMA_S01_S05_OK; TABELAS=$TABLES; MYSQL_ISOLADO=SIM"
