import test from 'node:test';
import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
const read = (path) => readFileSync(new URL(`../../${path}`, import.meta.url), 'utf8');

test('modo diagnosticar_seg usa workflow registrado e nao habilita release', () => {
  const workflow=read('.github/workflows/deploy.yml');
  assert.match(workflow, /          - diagnosticar_seg\n/);
  assert.match(workflow, /  seguranca_fase1:\n/);
  assert.match(workflow, /inputs\.modo == 'diagnosticar_seg'/);
  assert.match(workflow, /fail-fast: false/);
  for (const alvo of ['app-atual','mysql-oficial','codigo','php-alpine-experimental'])
    assert.match(workflow, new RegExp('          - '+alvo+'\\n'));
  assert.match(workflow, /inputs\.modo == 'validar' \|\| inputs\.modo == 'publicar'/);
  assert.match(workflow, /if: github\.event_name == 'workflow_dispatch' && \(inputs\.modo == 'validar' \|\| inputs\.modo == 'publicar'\)/);
});

test('diagnostico sem VPS e com registros mesmo para jobs reprovados', () => {
  const workflow=read('.github/workflows/deploy.yml');
  const job=workflow.split('  seguranca_fase1:\n')[1].split('\n  release:\n')[0];
  assert.match(job,/permissions:\n      contents: read\n      packages: read/);
  assert.match(job,/if: always\(\)/);
  assert.match(job,/sos-fase1-\$\{\{ matrix\.alvo \}\}-\$\{\{ github\.sha \}\}/);
  assert.doesNotMatch(job, /environment:\s*\n\s*name: production|ssh-agent|SERVER_SSH_KEY|REMOTE_HOST|modo=publicar/);
});

test('imagem Alpine experimental e isolada do compose de producao', () => {
  const d=read('docker/experiments/Dockerfile.php-alpine');
  assert.match(d,/ARG PHP_ALPINE_IMAGE/);
  assert.match(d,/FROM \$\{PHP_ALPINE_IMAGE\} AS extensoes/);
  assert.match(d,/FROM \$\{PHP_ALPINE_IMAGE\} AS runtime/);
  assert.match(d,/imagick-3\.8\.1/);
  assert.match(d,/PHP_VERSION_ID < 80513/);
  assert.doesNotMatch(read('compose.prod.yml'),/Dockerfile\.php-alpine|sos-fase1-alpine/);
});

test('triagem publica so relatorio sanitizado e mantem Trivy protegido', () => {
  const script=read('scripts/security/diagnostico_fase1.sh');
  assert.match(script,/--network bridge --user/);
  assert.match(script,/--read-only --cap-drop ALL --security-opt no-new-privileges/);
  assert.match(script,/--input \/inputs\/image\.tar/);
  assert.match(script,/possiveis_segredos_contagem/);
  assert.match(script,/achados_high_critical\.csv/);
  assert.doesNotMatch(script,/docker push |ssh |scp |gh workflow run.*publicar|migrate:fresh/);
});
