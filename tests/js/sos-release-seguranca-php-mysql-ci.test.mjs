import test from 'node:test';
import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';

const read = (f) => readFileSync(new URL(`../../${f}`, import.meta.url), 'utf8');

test('Base PHP de producao 8.5.13+ com digest e CLI+FPM verificados', () => {
  const base = read('docker/production/Dockerfile.php-base');
  assert.match(base, /^FROM php:8\.5\.13-fpm-alpine3\.24@sha256:[0-9a-f]{64} AS extensoes$/m);
  assert.match(base, /^FROM php:8\.5\.13-fpm-alpine3\.24@sha256:[0-9a-f]{64} AS runtime$/m);
  assert.match(base, /COPY --from=extensoes/);
  assert.ok(!base.split('AS runtime')[1].includes('imagemagick-dev'), 'Runtime deve excluir -dev');
  assert.match(base, /USER 1000:1000/);
  assert.match(base, /RUN apk upgrade --no-cache/);
  assert.match(base, /PHP_VERSION_ID < 80513/);
  assert.match(base, /php-fpm -tt/);
});

test('Builds Node Composer e Nginx com digest imutavel', () => {
  assert.match(read('docker/production/Dockerfile.app'), /^FROM node:24-bookworm-slim@sha256:[0-9a-f]{64} AS frontend$/m);
  assert.match(read('docker/production/Dockerfile.app'), /COPY --from=composer:2@sha256:[0-9a-f]{64}/);
  assert.match(read('docker/production/Dockerfile.web'), /^FROM nginx:1\.30\.8-alpine3\.24@sha256:[0-9a-f]{64}$/m);
  assert.match(read('docker/production/Dockerfile.web'), /RUN apk upgrade --no-cache/);
});

test('CI ensaia MySQL 8.4.13.1 pinado sem tocar na VPS', () => {
  const ci = read('.github/workflows/deploy.yml');
  assert.match(ci, /image: mysql:8\.4\.13\.1@sha256:[0-9a-f]{64}/);
  assert.match(ci, /docker pull mysql:8\.4\.13\.1@sha256:[0-9a-f]{64}/);
  assert.match(ci, /docker tag mysql:8\.4\.13\.1@sha256:[0-9a-f]{64} mysql:8\.4/);
  assert.match(ci, /php:8\.5\.13-fpm-alpine@sha256:[0-9a-f]{64} php-fpm -tt/);
  assert.match(ci, /--entrypoint php-fpm/);
});

test('Validacao de imagem e seguranca obrigatoria antes de publicar', () => {
  const ci = read('.github/workflows/deploy.yml');
  assert.match(ci, /Scan Trivy APP WEB MySQL e codigo/);
  assert.match(ci, /Exigir validacao e scan Trivy do mesmo SHA antes de publicar/);
  assert.match(ci, /sos-security-images-\$\{\{ github\.sha \}\}/);
  const script = read('scripts/security/scan_imagens_trivy.sh');
  assert.match(script, /--cache-dir \/cache\/trivy/);
  assert.match(script, /TMPDIR=\/cache\/tmp/);
  assert.match(script, /--input "\/inputs\/\$role\.tar"/);
});


test('CI prepara alias MySQL para restauracao antes da regressao', () => {
  const ci = read('.github/workflows/deploy.yml');
  const begin = ci.indexOf('  qualidade:');
  const end = ci.indexOf('  diagnostico_l02c:', begin);
  assert.ok(begin >= 0 && end > begin, 'Job qualidade ausente');
  const qualidade = ci.slice(begin, end);
  const pin = ci.match(/image: (mysql:8\.4\.13\.1@sha256:[0-9a-f]{64})/);
  assert.ok(pin, 'Imagem do service deve estar pinada');
  const alias = qualidade.indexOf('docker tag "$MYSQL_CI" mysql:8.4');
  const restore = qualidade.indexOf('BACKUP_TEST_MYSQL=1 bash tests/deploy/test_backup_gate.sh');
  assert.ok(qualidade.includes(`MYSQL_CI='${pin[1]}'`), 'Digest divergente do service');
  assert.ok(qualidade.includes('docker pull "$MYSQL_CI"'));
  assert.ok(alias > 0 && restore > alias, 'Alias MySQL deve existir antes da restauracao');
});

test('Nginx preflight resolve app sem rede e sem dependencia da VPS', () => {
  const workflow = read('.github/workflows/deploy.yml');
  const nginx = read('docker/production/nginx.conf');
  assert.match(nginx, /fastcgi_pass app:9000;/);
  const begin = workflow.indexOf('Validar conversao de imagem no container publicado');
  const end = workflow.indexOf('Scan Trivy APP WEB MySQL e codigo', begin);
  assert.ok(begin >= 0 && end > begin, 'Etapas de validacao ausentes');
  const preflight = workflow.slice(begin, end);
  assert.ok(preflight.includes('docker run --rm --network none --add-host app:127.0.0.1 --entrypoint nginx "$WEB_REPO:$TAG" -t'),
    'nginx -t deve resolver app via /etc/hosts sem rede externa');
  assert.ok(!preflight.includes('--network host'), 'rede do host proibida');
  assert.ok(!preflight.includes('docker compose up'), 'nao iniciar servicos no preflight');
});
