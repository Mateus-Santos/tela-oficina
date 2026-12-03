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

// Regressao executable usando Docker SIMULADO, sem daemon real na JAI.
import {mkdtempSync, mkdirSync, writeFileSync, chmodSync, readFileSync as readTestFileSync, rmSync} from 'node:fs';
import {tmpdir} from 'node:os';
import {join} from 'node:path';
import {spawnSync} from 'node:child_process';

test('apos construir Alpine, escaneia imagem LOCAL sem docker pull; exporta tar e gera JSON', () => {
  const script=read('scripts/security/diagnostico_fase1.sh');
  const scan=script.match(/scan_imagem\(\) \{[\s\S]*?\n\}/)?.[0];
  assert.ok(scan,'Funcao de scan ausente');
  assert.match(script, /scan_imagem "\$APP_TAG" local/);
  assert.match(script, /summary\['misconfig_high_critical'\]/);
  const dir=mkdtempSync(join(tmpdir(),'sos-fase1-local-'));
  try {
    const bin=join(dir,'bin'); mkdirSync(bin);
    const docker=join(bin,'docker');
    writeFileSync(docker, String.raw`#!/usr/bin/env bash
set -Eeuo pipefail
printf '%s\n' "$*" >> "$TEST_DOCKER_LOG"
if [[ "$1" == image && "$2" == inspect ]]; then
  if [[ "$FAKE_LOCAL_MISSING" == 1 ]]; then exit 59; fi
  if [[ "$*" == *--format* ]]; then printf '1024\n'; else printf '{"Id":"sha256:test"}\n'; fi
elif [[ "$1" == pull ]]; then
  if [[ "$2" == sos-fase1-alpine-app:* ]]; then echo 'ERRO_PULL_DE_IMAGEM_LOCAL' >&2; exit 94; fi
elif [[ "$1" == save ]]; then
  [[ "$2" == -o ]] || exit 95
  printf 'tar-simulado\n' > "$3"
fi
`);
    chmodSync(docker,0o755);
    const runner=String.raw`set -Eeuo pipefail
TMP="$TEST_TMP"
TRIVY='aquasec/trivy:unit'
ETAPA=inicializacao
mkdir -p "$TMP/inputs" "$TMP/private"
trivy() { test -s "$TMP/inputs/image.tar"; if [[ "$TEST_TRIVY_INVALID" == 1 ]]; then printf '{' > "$TMP/private/scan.json"; else printf '{"Results":[]}' > "$TMP/private/scan.json"; fi; }
` + scan + '\nscan_imagem "sos-fase1-alpine-app:unit" local\ntest -s "$TMP/private/scan.json"\n';
    const env={...process.env,PATH:bin+':'+process.env.PATH,
      TEST_TMP:dir,TEST_DOCKER_LOG:join(dir,'calls.log'),FAKE_LOCAL_MISSING:'0',TEST_TRIVY_INVALID:'0'};
    const ok=spawnSync('bash',['-c',runner],{env,encoding:'utf8'});
    assert.equal(ok.status,0,`scan local: ${ok.stdout} ${ok.stderr}`);
    const calls=readTestFileSync(join(dir,'calls.log'),'utf8');
    assert.match(calls,/image inspect sos-fase1-alpine-app:unit/);
    assert.match(calls,/save -o .*image\.tar sos-fase1-alpine-app:unit/);
    assert.match(calls,/pull aquasec\/trivy:unit/);
    assert.doesNotMatch(calls,/pull sos-fase1-alpine-app:/);
    rmSync(join(dir,'calls.log'));
    const missing=spawnSync('bash',['-c',runner],
      {env:{...env,FAKE_LOCAL_MISSING:'1'},encoding:'utf8'});
    assert.equal(missing.status,25,`imagem ausente deveria falhar com 25: ${missing.stderr}`);
    const missingCalls=readTestFileSync(join(dir,'calls.log'),'utf8');
    assert.doesNotMatch(missingCalls,/pull sos-fase1-alpine-app:/);
    assert.doesNotMatch(missingCalls,/save -o/);
    rmSync(join(dir,'calls.log'));
    const invalid=spawnSync('bash',['-c',runner],
      {env:{...env,TEST_TRIVY_INVALID:'1'},encoding:'utf8'});
    assert.notEqual(invalid.status,0,'Trivy JSON invalido deve reprovar a trilha');
    rmSync(join(dir,'calls.log'));
    const registry=runner.replace('scan_imagem "sos-fase1-alpine-app:unit" local',
      'scan_imagem "mysql:unit" registry');
    assert.notEqual(registry,runner,'O comando para teste do registry deve existir');
    const reg=spawnSync('bash',['-c',registry],{env,encoding:'utf8'});
    assert.equal(reg.status,0,`scan de registry: ${reg.stdout} ${reg.stderr}`);
    assert.match(readTestFileSync(join(dir,'calls.log'),'utf8'),/pull mysql:unit/);
  } finally {rmSync(dir,{recursive:true,force:true});}
});

test('relatorio separa CVEs de misconfiguracoes e continua emitindo evidencias', () => {
  const s=read('scripts/security/diagnostico_fase1.sh');
  assert.match(s,/summary\['misconfig_high_critical'\]/);
  assert.match(s,/summary\['possiveis_segredos_contagem'\]/);
  assert.match(s,/out\/'resumo\.json'/);
  assert.match(s,/achados_high_critical\.csv/);
  assert.match(s,/trap finalizar EXIT/);
  assert.match(s,/docker save -o "\$TMP\/inputs\/image\.tar" "\$imagem"/);
  assert.match(s,/trivy image --input \/inputs\/image\.tar/);
  assert.equal((s.match(/python3 -m json\.tool/g) || []).length,2);
});

// Regressao do erro real ECONNRESET no npm ci da trilha experimental Alpine.
import {mkdtempSync as mkdtempAlpine, readFileSync as readAlpine, rmSync as rmAlpine} from 'node:fs';
import {tmpdir as tmpdirAlpine} from 'node:os';
import {join as joinAlpine} from 'node:path';
import {spawnSync as spawnAlpine} from 'node:child_process';

test('Alpine reutiliza vendor e assets da imagem validada, sem novos npm/composer install', () => {
  const s=read('scripts/security/diagnostico_fase1.sh');
  const work=read('.github/workflows/deploy.yml');
  const job=work.split('  seguranca_fase1:\n')[1].split('\n  release:\n')[0];
  assert.match(job,/if: matrix\.alvo == 'app-atual' \|\| matrix\.alvo == 'php-alpine-experimental'/);
  assert.match(s,/docker pull "\$BASELINE_APP"/);
  assert.match(s,/BASELINE_PIN="\$\(docker image inspect/);
  assert.match(s,/APP_BASELINE_LABEL_SHA_DIVERGENTE/);
  assert.match(s,/APP_BASELINE_MANIFEST_DIVERGENTE/);
  assert.match(s,/APP_BASELINE_ARTEFATOS_AUSENTES/);
  assert.match(s,/--build-arg "BASELINE_APP_IMAGE=\$BASELINE_PIN"/);
  assert.match(s,/scan_imagem "\$APP_TAG" local/);
  const match=s.match(/python3 - "\$TMP\/Dockerfile\.alpine-app" <<'PY_APP_DOCKERFILE'\n([\s\S]*?)\nPY_APP_DOCKERFILE/);
  assert.ok(match,'Gerador Python do Dockerfile experimental ausente');
  const dir=mkdtempAlpine(joinAlpine(tmpdirAlpine(),'sos-alpine-artifacts-'));
  try {
    const dest=joinAlpine(dir,'Dockerfile.app');
    const result=spawnAlpine('python3',['-c',match[1],dest],{encoding:'utf8'});
    assert.equal(result.status,0,`Falha no gerador real: ${result.stderr}`);
    const dockerfile=readAlpine(dest,'utf8');
    assert.match(dockerfile,/FROM \$\{BASELINE_APP_IMAGE\} AS reference/);
    assert.match(dockerfile,/FROM \$\{PHP_BASE_IMAGE\} AS php-base/);
    assert.match(dockerfile,/COPY --from=reference --chown=1000:1000 \/var\/www\/html\/vendor/);
    assert.match(dockerfile,/COPY --from=reference --chown=1000:1000 \/var\/www\/html\/public\/build/);
    assert.match(dockerfile,/RUN addgroup -g 1000 -S sos && adduser -u 1000 -S -G sos -H sos/);
    assert.doesNotMatch(dockerfile,/npm ci|npm install|composer install|FROM node:/);
  } finally {rmAlpine(dir,{recursive:true,force:true});}
});
