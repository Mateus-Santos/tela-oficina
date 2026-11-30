#!/usr/bin/env bash
# Teste estatico de contratos de seguranca do deploy. Nenhum Docker real.
set -Eeuo pipefail
cd "$(dirname "$0")/../.."
python3 - <<'PY_TEST'
from pathlib import Path
s = Path('scripts/production/deploy_release.sh').read_text()
bs = Path('scripts/production/database_release.sh').read_text()
w = Path('.github/workflows/deploy.yml').read_text()
clone = Path('scripts/production/ensaio_schema_release.sh').read_text()
check = Path('scripts/production/verificar_migrations_release.php').read_text()
points = [
    'bash "$RELEASE/backup_release.sh" "$TAG"',
    'docker --config "$DOCKER_CFG" pull "$APP_REPO:$TAG"',
    'bash "$RELEASE/ensaio_schema_release.sh" "$TAG" "$DUMP"',
    'bash "$RELEASE/database_release.sh" precut "$TAG"',
    'INICIOU=1\nSOS_IMAGE_TAG="$TAG" docker compose',
    "echo '========== 7. TESTES HTTPS =========='",
]
# O HTTPS so pode ser verificado apos a troca de imagens.
for x in points:
    if x not in s: raise SystemExit(f'RELEASE_PRECUT_BLOQUEADO: falta {x}')
idx=[s.index(x) for x in points]
if idx != sorted(idx): raise SystemExit('RELEASE_PRECUT_BLOQUEADO: ordem incorreta')
if 'bash "$RELEASE/database_release.sh" migrate "$TAG"' in s:
    raise SystemExit('RELEASE_PRECUT_BLOQUEADO: migration depois da troca')
for x in ['--no-deps --pull never --entrypoint php app',
          'verificar_migrations_release.php antes',
          'verificar_migrations_release.php depois']:
    if x not in bs: raise SystemExit('RELEASE_PRECUT_BLOQUEADO: '+x)
for x in ['docker network create --internal', '--network "$NETWORK"',
          'timeout 900s docker exec -i', '--env-file "$PROJECT/.env"',
          'trap cleanup EXIT']:
    if x not in clone: raise SystemExit('RELEASE_PRECUT_BLOQUEADO: clone '+x)
for x in ['2026_11_28_180000_add_seguranca_to_anexos',
          "app()->environment('production')", 'Schema::hasColumns',
          'anexos_seguranca_eventos', 'anexos_exclusoes_pendentes']:
    if x not in check: raise SystemExit('RELEASE_PRECUT_BLOQUEADO: schema '+x)
for x in ['scripts/production/ensaio_schema_release.sh',
          'scripts/production/verificar_migrations_release.php',
          'tests/deploy/test_deploy.sh']:
    if x not in w: raise SystemExit('RELEASE_PRECUT_BLOQUEADO: workflow nao carrega '+x)
# Os scripts precisam estar no bloco SCP de entrega, nao apenas no lint.
scp=w.partition('      - name: Enviar somente configuracao e script')[2].partition('      - name: Publicar imagens existentes na VPS')[0]
for x in ['scripts/production/ensaio_schema_release.sh',
          'scripts/production/verificar_migrations_release.php']:
    if scp.count(x)!=1: raise SystemExit('RELEASE_PRECUT_BLOQUEADO: scp precisa enviar '+x)
# Regressao real do parser CLI, sem tocar no daemon, MySQL ou VPS.
# O Compose run nao possui --no-build (essa flag pertence a up/create).
import subprocess
help_result = subprocess.run(
    ['docker', 'compose', 'run', '--help'],
    check=True, capture_output=True, text=True
)
for flag in ['--rm', '--no-deps', '--pull', '--entrypoint']:
    if flag not in help_result.stdout:
        raise SystemExit(f'RELEASE_PRECUT_BLOQUEADO: Compose run sem {flag}')
precut_section = bs.split('elif [[ "$MODO" == precut ]]', 1)[1].split('\nelse\n', 1)[0]
if '--no-build' in precut_section:
    raise SystemExit('RELEASE_PRECUT_BLOQUEADO: --no-build invalido em compose run')
print('COMPOSE_RUN_FLAGS_REAIS=APROVADAS')
print('TESTE_RELEASE_PRECUT_OK: backup -> clone -> migration -> troca de imagens -> HTTPS')
PY_TEST
