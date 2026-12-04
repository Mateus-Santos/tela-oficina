import test from 'node:test';
import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
const read=(file)=>readFileSync(new URL(`../../${file}`,import.meta.url),'utf8');
test('Fase 2 Alpine runtime separado e nao-root no final',()=>{
 const b=read('docker/production/Dockerfile.php-base');
 const a=read('docker/production/Dockerfile.app');
 assert.equal((b.match(/FROM php:8\.5\.13-fpm-alpine3\.24@sha256:[0-9a-f]{64}/g)||[]).length,2);
 assert.match(b,/COPY --from=extensoes \/usr\/local\/lib\/php\/extensions/);
 assert.match(b,/php-fpm -tt/);
 assert.match(b,/USER 1000:1000/);
 assert.ok(!b.split('AS runtime')[1].includes('imagemagick-dev'));
 assert.match(a,/FROM php-base AS composer-deps\nUSER root/);
 assert.match(a,/FROM php-base AS runtime\nUSER root/);
 assert.match(a,/RUN test "\$\(id -u sos\)" = "1000"/);
 assert.match(a,/USER 1000:1000/);
 assert.doesNotMatch(a,/RUN groupadd|RUN useradd/);
});
test('Fase 2 preserva scanner completo e impede publicacao sem gate',()=>{
 const w=read('.github/workflows/deploy.yml');
 const scan=read('scripts/security/scan_imagens_trivy.sh');
 assert.match(w,/Exigir validacao e scan Trivy do mesmo SHA antes de publicar/);
 assert.match(w,/Scan Trivy APP WEB MySQL e codigo/);
 for(const role of ['app','web','mysql'])assert.match(scan,new RegExp(`for role in app web mysql`));
 assert.match(scan,/if blocking:/);
 assert.doesNotMatch(scan,/--ignore-unfixed|--severity LOW|exit 0\s*#.*ignore/i);
});
test('Fase 1 continua capaz de montar candidato Alpine com UID 1000',()=>{
 const s=read('scripts/security/diagnostico_fase1.sh');
 assert.match(s,/RUN test \"\$\(id -u sos\)\"/);
 assert.match(s,/RUN addgroup -g 1000 -S sos/);
});
