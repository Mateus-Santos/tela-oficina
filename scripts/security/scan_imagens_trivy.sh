#!/usr/bin/env bash
# Runner efemero do GitHub Actions. Nao acessa VPS nem altera banco.
set -Eeuo pipefail
umask 077

: "${RUNNER_TEMP:?Execucao permitida somente no runner isolado}"
: "${SEC_APP_IMAGE:?Imagem GHCR APP obrigatoria}"
: "${SEC_WEB_IMAGE:?Imagem GHCR WEB obrigatoria}"
: "${SEC_MYSQL_IMAGE:?Imagem MySQL corrigida obrigatoria}"

# Substituido na geracao controlada do patch (digest pinado).
TRIVY_IMAGE='aquasec/trivy:0.77.0@sha256:6c905f47039ccead7e05e9c452b9a880e02d5a410d7eb6b70fa71fd9f7f54a36'
[[ "$TRIVY_IMAGE" == aquasec/trivy:0.77.0@sha256:* ]] || { echo 'Scanner nao pinado'; exit 10; }

ROOT="$(mktemp -d "$RUNNER_TEMP/sos-sec-ci-XXXXXXXX")"
mkdir -m 700 "$ROOT/cache" "$ROOT/cache/tmp" "$ROOT/cache/config" "$ROOT/inputs" "$ROOT/private" "$ROOT/public"
OUT="$RUNNER_TEMP/sos-security-report"
mkdir -p -m 700 "$OUT"

cleanup() {
  local code=$?
  trap - EXIT
  rm -rf -- "$ROOT"
  exit "$code"
}
trap cleanup EXIT

for c in docker df awk python3 sha256sum; do
  command -v "$c" >/dev/null || { echo "Ferramenta obrigatoria ausente: $c" >&2; exit 11; }
done

# Nao montar /var/run/docker.sock dentro do scanner.
docker pull "$TRIVY_IMAGE" >/dev/null

run_trivy() {
  docker run --rm --user "$(id -u):$(id -g)" \
    --security-opt no-new-privileges --cap-drop ALL \
    --read-only --tmpfs /tmp:rw,nosuid,nodev,size=64m \
    --network bridge \
    -e TMPDIR=/cache/tmp -e HOME=/cache -e XDG_CACHE_HOME=/cache -e XDG_CONFIG_HOME=/cache/config \
    -v "$ROOT/cache:/cache:rw" \
    -v "$ROOT/inputs:/inputs:ro" \
    -v "$ROOT/private:/out:rw" \
    -v "$GITHUB_WORKSPACE:/src:ro" \
    "$TRIVY_IMAGE" --cache-dir /cache/trivy "$@"
}

# O mesmo banco CVE e reutilizado para APP, WEB e MySQL.
scans_ok=0
for role in app web mysql; do
  case "$role" in
    app) IMAGE="$SEC_APP_IMAGE" ;;
    web) IMAGE="$SEC_WEB_IMAGE" ;;
    mysql) IMAGE="$SEC_MYSQL_IMAGE" ;;
  esac
  echo "===== CVE image: $role ====="
  if [[ "$role" == mysql && "${SEC_MYSQL_LOCAL:-0}" == 1 ]]; then
    [[ "${GITHUB_SHA:-}" =~ ^[0-9a-f]{40}$ ]] || { echo 'SHA_CI_INVALIDO'; exit 26; }
    [[ "$IMAGE" == "sos-mysql-ci-hardened:${GITHUB_SHA:0:12}" ]] || { echo 'IMAGEM_MYSQL_LOCAL_NAO_AUTORIZADA'; exit 26; }
    docker image inspect "$IMAGE" >/dev/null || { echo 'MYSQL_LOCAL_AUSENTE'; exit 27; }
  else
    docker pull "$IMAGE" >/dev/null
  fi
  if [[ "$role" == mysql ]]; then
    # Testa o pacote instalado no artefato oficial, sem iniciar mysqld.
    docker run --rm --network none --entrypoint sh "$IMAGE" -c \
      'rpm -q mysql-community-server-minimal || rpm -q mysql-community-server' \
      > "$OUT/mysql-pacote.txt"
    sed 's/^/MYSQL_RPM=/' "$OUT/mysql-pacote.txt"
  fi
  size="$(docker image inspect "$IMAGE" --format '{{.Size}}')"
  free="$(df -Pk "$ROOT" | awk 'NR==2{print $4}')"
  [[ "$size" =~ ^[0-9]+$ && "$free" =~ ^[0-9]+$ ]] || { echo "Disco indeterminado: $role" >&2; exit 20; }
  required=$((size * 2 / 1024 + 1572864))
  ((free >= required)) || { echo "Disco insuficiente para $role: livre=${free}KB necessario=${required}KB" >&2; exit 21; }
  docker save -o "$ROOT/inputs/$role.tar" "$IMAGE"
  run_trivy image --input "/inputs/$role.tar" \
    --scanners vuln --format json --output "/out/$role.json" --timeout 20m
  [[ -s "$ROOT/private/$role.json" ]] || { echo "Relatorio Trivy vazio: $role" >&2; exit 22; }
  ((scans_ok+=1))
  rm -f -- "$ROOT/inputs/$role.tar"
done
[[ "$scans_ok" == 3 ]] || { echo 'Scans de imagens incompletos' >&2; exit 23; }

# Configuracao e segredos do checkout, sem exportar payloads de segredo.
echo '===== Secret e misconfig do codigo ====='
run_trivy fs --skip-dirs /src/.git --scanners secret,misconfig --format json \
  --output /out/source.json --timeout 20m /src
[[ -s "$ROOT/private/source.json" ]] || { echo 'Scan codigo vazio'; exit 24; }

# So CVE, pacote, versao, severidade e contagens podem deixar o runner.
python3 - "$ROOT/private" "$OUT" <<'PY'
import json
import pathlib
import sys

source = pathlib.Path(sys.argv[1]); out = pathlib.Path(sys.argv[2])
all_reports = {}
blocking = []
for role in ('app', 'web', 'mysql'):
    raw = json.loads((source / f'{role}.json').read_text())
    findings = []
    for group in raw.get('Results') or []:
        for issue in group.get('Vulnerabilities') or []:
            findings.append({
                'target': group.get('Target'),
                'class': group.get('Class'),
                'type': group.get('Type'),
                'status': issue.get('Status'),
                'fix_available': bool(issue.get('FixedVersion')),
                'cve': issue.get('VulnerabilityID'),
                'package': issue.get('PkgName'),
                'installed': issue.get('InstalledVersion'),
                'fixed': issue.get('FixedVersion'),
                'severity': issue.get('Severity'),
            })
    counts = {sev: sum(x['severity'] == sev for x in findings)
              for sev in ('CRITICAL', 'HIGH', 'MEDIUM', 'LOW', 'UNKNOWN')}
    high = counts['HIGH'] + counts['CRITICAL']
    if high:
        blocking.append(f'{role}: {high} alertas HIGH/CRITICAL')
    all_reports[role] = {'counts': counts, 'findings': findings, 'total': len(findings),
                         'high_critical_fixable': sum(x['fix_available'] for x in findings if x['severity'] in ('CRITICAL','HIGH'))}

raw = json.loads((source / 'source.json').read_text())
misconfigs = []; secrets = 0
for group in raw.get('Results') or []:
    secrets += len(group.get('Secrets') or [])
    for item in group.get('Misconfigurations') or []:
        if item.get('Status') != 'PASS':
            misconfigs.append({'target': group.get('Target'), 'id': item.get('ID'), 'severity': item.get('Severity'),
                               'status': item.get('Status')})

bad_cfg = sum(x['severity'] in ('HIGH', 'CRITICAL') for x in misconfigs)
if bad_cfg: blocking.append(f'{bad_cfg} misconfigs HIGH/CRITICAL')
if secrets: blocking.append(f'{secrets} possiveis segredos')
all_reports['code'] = {'possible_secrets_count': secrets,
                       'misconfig_count': len(misconfigs),
                       'misconfigurations': misconfigs}
all_reports['blocking'] = blocking
(out / 'security-summary.json').write_text(json.dumps(all_reports, ensure_ascii=False, indent=2))
for name in ('app', 'web', 'mysql'):
    print(name.upper(), all_reports[name]['counts'])
print('MISCONFIG_HIGH_CRITICAL=', bad_cfg, 'POSSIVEIS_SEGREDOS=', secrets)
if blocking:
    print('BLOQUEIO=', '; '.join(blocking))
    sys.exit(33)
print('GATE_TRIVY_CI=APROVADO; high_critical=0; secrets=0')
PY
