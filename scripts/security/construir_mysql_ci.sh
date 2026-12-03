#!/usr/bin/env bash
# Runner GitHub Actions: cria, inicializa e testa MySQL SEM rede ou persistencia externa.
set -Eeuo pipefail
umask 077
: "${RUNNER_TEMP:?}" "${GITHUB_SHA:?}" "${GITHUB_OUTPUT:?}"
[[ "${GITHUB_EVENT_NAME:-}" == workflow_dispatch ]] || { echo 'EVENTO_PROIBIDO'; exit 10; }
# O PR #174 foi integrado: permitir validacao no novo SHA da master.
# Outras refs continuam proibidas; o workflow chama este script somente em modo validar.
case "${GITHUB_REF:-}" in
  refs/heads/master|refs/heads/release/sos-20261202-pr173-p05-colaboradores) ;;
  *) echo 'REF_PROIBIDA'; exit 10 ;;
esac
[[ "$GITHUB_SHA" =~ ^[0-9a-f]{40}$ ]] || { echo 'SHA_INVALIDO'; exit 10; }
for cmd in docker awk grep; do command -v "$cmd" >/dev/null || { echo "FALTA=$cmd" >&2; exit 11; }; done
PIN='mysql:8.4.13.1@sha256:dda33f32f0a2dce4cdbf3ffc3ea4db2a99d8f3fa4f22ad41986995f5b9fa46e5'
IMAGE="sos-mysql-ci-hardened:${GITHUB_SHA:0:12}"
LOG="$(mktemp "$RUNNER_TEMP/sos-mysql-build-XXXXXXXX.log")"
CID=''
cleanup() {
  code=$?
  trap - EXIT
  if [[ -n "$CID" ]]; then docker rm -f -v "$CID" >/dev/null 2>&1 || :; fi
  rm -f -- "$LOG"
  exit "$code"
}
trap cleanup EXIT
[[ -f docker/security/Dockerfile.mysql-ci-hardened ]] || { echo 'DOCKERFILE_MYSQL_AUSENTE'; exit 12; }
grep -Fqx "FROM $PIN" docker/security/Dockerfile.mysql-ci-hardened || { echo 'MYSQL_SEM_DIGEST_OFICIAL'; exit 13; }
echo '===== MYSQL CI / BUILD LOCAL, SEM GHCR PUSH ====='
if ! docker buildx build --load --progress plain -f docker/security/Dockerfile.mysql-ci-hardened \
      -t "$IMAGE" . >"$LOG" 2>&1; then
  echo 'BUILD_MYSQL_CI_FALHOU; ultimas linhas:' >&2
  tail -n 45 "$LOG" >&2
  exit 14
fi
docker image inspect "$IMAGE" >/dev/null
# MySQL e seus clientes continuam presentes; gosu/mysql-shell estao ausentes.
docker run --rm --network none --entrypoint sh "$IMAGE" -ec '
  test "$(id -u)" = "999"
  test ! -e /usr/local/bin/gosu
  ! rpm -q mysql-shell >/dev/null 2>&1
  rpm -q mysql-community-server-minimal
  mysqld --version
  mysql --version
'
echo '===== MYSQL CI / INIT E SQL ISOLADOS ====='
CID="$(docker run -d --network none --label sos.security.scope=ci-only \
  -e MYSQL_ROOT_PASSWORD=senha_descartavel_somente_ci_174 \
  -e MYSQL_DATABASE=sos_ci_smoke "$IMAGE")"
[[ "$CID" =~ ^[0-9a-f]{64}$ ]] || { echo 'CONTAINER_MYSQL_INVALIDO' >&2; exit 15; }
READY=0
for _ in $(seq 1 60); do
  if docker exec "$CID" mysql -uroot -psenha_descartavel_somente_ci_174 -Nse 'SELECT 1' 2>/dev/null | grep -qx 1; then
    READY=1; break
  fi
  if [[ "$(docker inspect -f '{{.State.Running}}' "$CID" 2>/dev/null)" != true ]]; then break; fi
  sleep 2
done
if [[ "$READY" != 1 ]]; then
  echo 'MYSQL_CI_NAO_INICIALIZOU_OU_SQL_FALHOU; sem publicacao de imagem' >&2
  docker logs --tail 30 "$CID" >&2 || :
  exit 16
fi
docker rm -f -v "$CID" >/dev/null
CID=''
printf 'image=%s\n' "$IMAGE" >> "$GITHUB_OUTPUT"
echo "MYSQL_CI_TESTADO=$IMAGE; GO_BINARIO=REMOVIDO; MYSQL_SHELL=REMOVIDO; SQL=OK; VPS=SEM_ACESSO"
