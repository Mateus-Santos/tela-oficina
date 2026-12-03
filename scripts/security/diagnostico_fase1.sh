#!/usr/bin/env bash
# FASE 1 / SOMENTE GITHUB ACTIONS: testes descartaveis e triagem, sem producao.
set -Eeuo pipefail
umask 077

ALVO="${1:-}"
case "$ALVO" in app-atual|mysql-oficial|codigo|php-alpine-experimental) ;; *) echo 'ALVO_INVALIDO' >&2; exit 2;; esac
: "${RUNNER_TEMP:?Runner temporario obrigatorio}"
: "${GITHUB_WORKSPACE:?Checkout do runner obrigatorio}"
: "${BASELINE_SHA:?SHA da imagem base obrigatorio}"
[[ "$BASELINE_SHA" =~ ^[a-f0-9]{40}$ ]] || { echo 'BASELINE_SHA_INVALIDO' >&2; exit 3; }
[[ "${GITHUB_EVENT_NAME:-}" == workflow_dispatch ]] || { echo 'SOMENTE_WORKFLOW_DISPATCH' >&2; exit 3; }
[[ "${GITHUB_REF:-}" == refs/heads/release/sos-20261202-pr173-p05-colaboradores ]] || { echo 'BRANCH_NAO_AUTORIZADA' >&2; exit 3; }

TRIVY='aquasec/trivy:0.77.0@sha256:6c905f47039ccead7e05e9c452b9a880e02d5a410d7eb6b70fa71fd9f7f54a36'
MYSQL='mysql:8.4.13.1@sha256:dda33f32f0a2dce4cdbf3ffc3ea4db2a99d8f3fa4f22ad41986995f5b9fa46e5'
APP_REPO='ghcr.io/mateus-santos/sosmecanica-app'
OUT="$RUNNER_TEMP/sos-fase1-$ALVO"
TMP="$(mktemp -d "$RUNNER_TEMP/sos-fase1-work-XXXXXXXX")"
mkdir -p -m 700 "$OUT" "$TMP/cache" "$TMP/cache/tmp" "$TMP/cache/config" "$TMP/inputs" "$TMP/private"
ETAPA=inicializacao
PIN_ALPINE=''

finalizar() {
  local retorno=$?
  trap - EXIT
  export DIAG_RC="$retorno" DIAG_ETAPA="$ETAPA" DIAG_ALVO="$ALVO" DIAG_BASELINE_SHA="$BASELINE_SHA" DIAG_ALPINE_PIN="$PIN_ALPINE"
  python3 - "$TMP/private" "$OUT" <<'PY' || true
import collections,csv,json,os,pathlib,sys
private=pathlib.Path(sys.argv[1]); out=pathlib.Path(sys.argv[2]); target=os.environ['DIAG_ALVO']; rc=int(os.environ['DIAG_RC'])
summary={'alvo':target,'execucao':'CONCLUIDA' if rc==0 else 'FALHOU',
  'erro_exit_code':rc,'etapa_final':os.environ['DIAG_ETAPA'],
  'baseline_sha':os.environ['DIAG_BASELINE_SHA'],
  'php_alpine_imagem_pino':os.environ.get('DIAG_ALPINE_PIN',''),
  'autorizacao_producao':'NAO', 'redes_vps_acessadas':False,
  'observacao':'Diagnostico; status CONCLUIDA nao significa CVEs corrigidas.'}
raw=private/'scan.json'
try: doc=json.loads(raw.read_text()) if raw.exists() else {}
except (ValueError,OSError): doc={}; summary['relatorio_trivy']='INVALIDO'
else: summary['relatorio_trivy']='PRESENTE' if raw.exists() else 'NAO_EXECUTADO'
findings=[]; misconfigs=[]; secrets=0
for group in doc.get('Results') or []:
 for v in group.get('Vulnerabilities') or []:
  findings.append({'alvo':target,'componente':group.get('Target'),'classe':group.get('Class'),
   'tipo':group.get('Type'),'cve':v.get('VulnerabilityID'),'pacote':v.get('PkgName'),
   'instalada':v.get('InstalledVersion'),'correcao':v.get('FixedVersion'),
   'severidade':v.get('Severity'),'status':v.get('Status')})
 secrets+=len(group.get('Secrets') or [])
 for x in group.get('Misconfigurations') or []:
  if x.get('Status')=='PASS': continue
  misconfigs.append({'arquivo':group.get('Target'), 'id':x.get('ID'),
   'severidade':x.get('Severity'), 'status':x.get('Status')})
counts=dict(collections.Counter(x['severidade'] for x in findings))
summary['vulnerabilidades_por_severidade']=counts
summary['high_critical']=counts.get('HIGH',0)+counts.get('CRITICAL',0)
summary['high_critical_com_correcao_indicada']=sum(bool(x['correcao']) for x in findings if x['severidade'] in ('HIGH','CRITICAL'))
summary['possiveis_segredos_contagem']=secrets
summary['misconfiguracoes']=misconfigs
summary['misconfig_high_critical']=sum(x['severidade'] in ('HIGH','CRITICAL') for x in misconfigs)
summary['alto_critico_nao_e_sinonimo_de_exploravel']=True
with (out/'achados_high_critical.csv').open('w',newline='') as f:
 cols=['alvo','componente','classe','tipo','cve','pacote','instalada','correcao','severidade','status']; w=csv.DictWriter(f,fieldnames=cols);w.writeheader()
 for row in findings:
  if row['severidade'] in ('HIGH','CRITICAL'): w.writerow(row)
(out/'resumo.json').write_text(json.dumps(summary,indent=2,ensure_ascii=False)+'\n')
print('DIAGNOSTICO_ALVO='+target,'STATUS='+summary['execucao'],'HIGH_CRITICAL='+str(summary['high_critical']), 'RESUMO='+str(out/'resumo.json'))
PY
  rm -rf -- "$TMP"
  exit "$retorno"
}
trap finalizar EXIT

for cmd in docker python3 df awk; do command -v "$cmd" >/dev/null || { echo "FERRAMENTA_AUSENTE=$cmd" >&2; exit 10; }; done

trivy() {
  docker run --rm --network bridge --user "$(id -u):$(id -g)" \
    --read-only --cap-drop ALL --security-opt no-new-privileges \
    --tmpfs /tmp:rw,nosuid,nodev,size=64m \
    -e TMPDIR=/cache/tmp -e HOME=/cache -e XDG_CACHE_HOME=/cache \
    -e XDG_CONFIG_HOME=/cache/config \
    -v "$TMP/cache:/cache:rw" -v "$TMP/inputs:/inputs:ro" \
    -v "$TMP/private:/out:rw" -v "$GITHUB_WORKSPACE:/src:ro" \
    "$TRIVY" --cache-dir /cache/trivy "$@"
}

scan_imagem() {
  local imagem="$1" origem="${2:-registry}" bytes livres precisa
  # Imagem experimental ja existe neste runner e NAO esta publicada em registry.
  case "$origem" in
    registry)
      ETAPA=baixar_imagem
      docker pull "$imagem" >/dev/null
      ;;
    local)
      ETAPA=inspecionar_imagem_local
      docker image inspect "$imagem" >/dev/null || {
        echo "IMAGEM_LOCAL_AUSENTE=$imagem (nao tentar pull remoto)" >&2
        return 25
      }
      ;;
    *)
      echo "ORIGEM_IMAGEM_INVALIDA=$origem" >&2
      return 26
      ;;
  esac
  bytes="$(docker image inspect "$imagem" --format '{{.Size}}')"
  livres="$(df -Pk "$TMP" | awk 'NR==2{print $4}')"
  [[ "$bytes" =~ ^[0-9]+$ && "$livres" =~ ^[0-9]+$ ]] || { echo 'DISCO_INDETERMINADO' >&2; return 20; }
  precisa=$((bytes * 2 / 1024 + 1048576))
  (( livres > precisa )) || { echo "DISCO_INSUFICIENTE=${livres}KB exigido=${precisa}KB" >&2; return 21; }
  ETAPA=exportar_imagem
  docker save -o "$TMP/inputs/image.tar" "$imagem"
  ETAPA=trivy_imagem
  docker pull "$TRIVY" >/dev/null
  trivy image --input /inputs/image.tar --scanners vuln --format json --output /out/scan.json --timeout 20m
  test -s "$TMP/private/scan.json"
  python3 -m json.tool "$TMP/private/scan.json" >/dev/null
  rm -f "$TMP/inputs/image.tar"
}

case "$ALVO" in
 app-atual)
   scan_imagem "$APP_REPO:$BASELINE_SHA"
   ;;
 mysql-oficial)
   ETAPA=inspecao_mysql
   docker pull "$MYSQL" >/dev/null
   docker run --rm --network none --entrypoint sh "$MYSQL" -c \
     'rpm -q mysql-community-server-minimal || rpm -q mysql-community-server' \
     | sed -E 's/[^a-zA-Z0-9_.+:-]/_/g' > "$OUT/mysql-rpm.txt"
   scan_imagem "$MYSQL"
   ;;
 codigo)
   ETAPA=trivy_codigo
   docker pull "$TRIVY" >/dev/null
   trivy fs --skip-dirs /src/.git --scanners secret,misconfig \
     --format json --output /out/scan.json --timeout 20m /src
   test -s "$TMP/private/scan.json"
   python3 -m json.tool "$TMP/private/scan.json" >/dev/null
   ;;
 php-alpine-experimental)
   ETAPA=resolver_alpine
   TAG_PHP='php:8.5.13-fpm-alpine3.24'
   docker pull "$TAG_PHP" >/dev/null
   PIN_ALPINE="$(docker image inspect "$TAG_PHP" --format '{{index .RepoDigests 0}}')"
   [[ "$PIN_ALPINE" =~ ^(docker.io/library/)?php@sha256:[a-f0-9]{64}$ ]] || { echo 'DIGEST_ALPINE_NAO_CONFIRMADO' >&2; exit 30; }
   BASE_TAG="sos-fase1-alpine-base:${GITHUB_SHA:0:12}"
   APP_TAG="sos-fase1-alpine-app:${GITHUB_SHA:0:12}"
   ETAPA=build_php_alpine
   if ! docker build --progress plain \
        --file docker/experiments/Dockerfile.php-alpine \
        --build-arg "PHP_ALPINE_IMAGE=$PIN_ALPINE" \
        -t "$BASE_TAG" . > "$TMP/build-php.log" 2>&1; then
     echo 'BUILD_ALPINE_BASE_FALHOU: ultimas linhas da compilacao no runner' >&2
     tail -n 45 "$TMP/build-php.log" >&2
     exit 41
   fi
   # O objetivo e comparar runtimes PHP, nao reconstruir Node/Composer.
   # Usar os assets e vendor da imagem APP BASELINE JA VALIDADA no GHCR.
   # O checkout atual fornece o codigo; manifests devem coincidir com a baseline.
   ETAPA=validar_app_baseline
   BASELINE_APP="$APP_REPO:$BASELINE_SHA"
   docker pull "$BASELINE_APP" >/dev/null
   [[ "$(docker image inspect "$BASELINE_APP" --format '{{index .Config.Labels "org.opencontainers.image.revision"}}')" == "$BASELINE_SHA" ]] || {
     echo 'APP_BASELINE_LABEL_SHA_DIVERGENTE' >&2; exit 43;
   }
   BASELINE_PIN="$(docker image inspect "$BASELINE_APP" --format '{{index .RepoDigests 0}}')"
   [[ "$BASELINE_PIN" =~ ^ghcr\.io/mateus-santos/sosmecanica-app@sha256:[a-f0-9]{64}$ ]] || {
     echo 'APP_BASELINE_DIGEST_NAO_CONFIRMADO' >&2; exit 44;
   }
   for arquivo in composer.json composer.lock package.json package-lock.json; do
     LOCAL_HASH="$(sha256sum "$arquivo" | awk '{print $1}')"
     IMAGEM_HASH="$(docker run --rm --network none --entrypoint sha256sum "$BASELINE_APP" "/var/www/html/$arquivo" | awk '{print $1}')"
     [[ "$LOCAL_HASH" == "$IMAGEM_HASH" ]] || {
       echo "APP_BASELINE_MANIFEST_DIVERGENTE=$arquivo" >&2; exit 45;
     }
   done
   docker run --rm --network none --entrypoint sh "$BASELINE_APP" -ec \
     'test -s /var/www/html/vendor/autoload.php && test -s /var/www/html/public/build/manifest.json' || {
       echo 'APP_BASELINE_ARTEFATOS_AUSENTES' >&2; exit 46;
     }
   # Gerar Dockerfile DESCARTAVEL: remover apenas os estagios frontend/composer,
   # sem alterar o Dockerfile.app versionado nem os Dockerfiles de producao.
   ETAPA=preparar_app_alpine
   python3 - "$TMP/Dockerfile.alpine-app" <<'PY_APP_DOCKERFILE'
from pathlib import Path
import sys
s=Path('docker/production/Dockerfile.app').read_text()
start=s.index('FROM node:24-bookworm-slim@sha256:')
base=s.index('FROM ${PHP_BASE_IMAGE} AS php-base',start)
composer=s.index('FROM php-base AS composer-deps',base)
runtime=s.index('FROM php-base AS runtime',composer)
assert s.count('FROM php-base AS runtime')==1
assert s.count('COPY --from=composer-deps --chown=1000:1000 /var/www/html/vendor /var/www/html/vendor')==1
assert s.count('COPY --from=frontend --chown=1000:1000 /build/public/build /var/www/html/public/build')==1
assert sum(s.count(x) for x in [
    'RUN groupadd --gid 1000 sos && useradd --uid 1000 --gid 1000 --create-home --shell /usr/sbin/nologin sos',
    'RUN test "$(id -u sos)" = "1000" && test "$(id -g sos)" = "1000"'])==1
s=(s[:start]
   + 'ARG BASELINE_APP_IMAGE\nFROM ${BASELINE_APP_IMAGE} AS reference\n'
   + s[base:composer]
   + s[runtime:])
s=s.replace('COPY --from=composer-deps --chown=1000:1000 /var/www/html/vendor /var/www/html/vendor',
            'COPY --from=reference --chown=1000:1000 /var/www/html/vendor /var/www/html/vendor')
s=s.replace('COPY --from=frontend --chown=1000:1000 /build/public/build /var/www/html/public/build',
            'COPY --from=reference --chown=1000:1000 /var/www/html/public/build /var/www/html/public/build')
s=s.replace('RUN groupadd --gid 1000 sos && useradd --uid 1000 --gid 1000 --create-home --shell /usr/sbin/nologin sos',
            'RUN addgroup -g 1000 -S sos && adduser -u 1000 -S -G sos -H sos')
s=s.replace('RUN test "$(id -u sos)" = "1000" && test "$(id -g sos)" = "1000"',
            'RUN addgroup -g 1000 -S sos && adduser -u 1000 -S -G sos -H sos')
assert 'npm ci' not in s and 'composer install' not in s
Path(sys.argv[1]).write_text(s)
PY_APP_DOCKERFILE
   ETAPA=build_app_alpine
   if ! docker build --progress plain \
        --file "$TMP/Dockerfile.alpine-app" \
        --build-arg "PHP_BASE_IMAGE=$BASE_TAG" \
        --build-arg "BASELINE_APP_IMAGE=$BASELINE_PIN" \
        -t "$APP_TAG" . > "$TMP/build-app.log" 2>&1; then
     echo 'BUILD_APP_ALPINE_FALHOU: ultimas linhas da compilacao no runner' >&2
     tail -n 45 "$TMP/build-app.log" >&2
     exit 42
   fi
   ETAPA=smoke_php_alpine
   docker run --rm --network none --entrypoint php "$APP_TAG" \
     -r 'if (PHP_VERSION_ID < 80513 || !extension_loaded("imagick") || !function_exists("imagewebp")) exit(1); echo PHP_VERSION, PHP_EOL;'
   docker run --rm --network none --entrypoint php-fpm "$APP_TAG" -tt >/dev/null
   docker run --rm --network none --entrypoint php "$APP_TAG" \
     /var/www/html/scripts/production/verificar_imagens.php
   scan_imagem "$APP_TAG" local
   ;;
esac
ETAPA=diagnostico_concluido
