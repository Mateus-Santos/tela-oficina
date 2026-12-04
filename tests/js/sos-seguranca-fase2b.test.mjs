import test from 'node:test';
import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
const read=(file)=>readFileSync(new URL(`../../${file}`,import.meta.url),'utf8');
test('MySQL CI derivado de digest oficial e sem gosu/mysql-shell',()=>{
 const s=read('docker/security/Dockerfile.mysql-ci-hardened');
 assert.match(s,/^FROM mysql:8\.4\.13\.1@sha256:[a-f0-9]{64}$/m);
 assert.match(s,/microdnf remove -y mysql-shell/);
 assert.match(s,/rm -f \/usr\/local\/bin\/gosu/);
 assert.match(s,/USER mysql\s*$/m);
 assert.match(s,/rpm -q mysql-community-server-minimal/);
});
test('MySQL CI testado com inicializacao e SQL antes do scanner',()=>{
 const s=read('scripts/security/construir_mysql_ci.sh');
 assert.match(s,/docker buildx build --load/);
 assert.match(s,/--network none/);
 assert.match(s,/SELECT 1/);
 assert.match(s,/mysql-shell/);
 assert.match(s,/GITHUB_REF/);
 assert.doesNotMatch(s,/docker push|ssh |scp |migrate:fresh|gh workflow run.*publicar/);
});
test('Scan usa imagem local SOMENTE MySQL, continua fail-closed',()=>{
 const s=read('scripts/security/scan_imagens_trivy.sh');
 const w=read('.github/workflows/deploy.yml');
 assert.match(s,/SEC_MYSQL_LOCAL/);
 assert.match(s,/IMAGEM_MYSQL_LOCAL_NAO_AUTORIZADA/);
 assert.match(s,/docker image inspect "\$IMAGE"/);
 assert.match(s,/docker pull "\$IMAGE"/);
 assert.match(s,/if blocking:/);
 assert.match(w,/steps\.mysql_ci\.outputs\.image/);
 assert.match(w,/Scan Trivy APP WEB MySQL e codigo/);
 assert.match(w,/Exigir validacao e scan Trivy do mesmo SHA antes de publicar/);
});
test('Dockerfiles antes vulneraveis agora nao-root; Sail sem APT recomendados',()=>{
 const s=read('docker/8.5/Dockerfile');
 const e=read('docker/experiments/Dockerfile.php-alpine');
 const c=read('compose.yaml');
 assert.match(s,/USER sail\s*\nENTRYPOINT/);
 assert.match(s,/ARG WWWUSER=1000/);
 assert.match(c,/WWWUSER: '\$\{WWWUSER:-1000\}'/);
 assert.doesNotMatch(s,/apt-get install -y (?!--no-install-recommends)/);
 assert.match(e,/USER 1000:1000\s*$/);
 const st=read('docker/8.5/start-container');
 assert.doesNotMatch(st,/^\s*(?:usermod|exec\s+gosu)\b/m);
 assert.match(st,/id -u/);
 const sup=read('docker/8.5/supervisord.conf');
 assert.match(sup,/user=sail/);
 assert.doesNotMatch(sup,/^user=root$/m);
});


test('MySQL CI permite SHA master mergeado sem autorizar outras refs',()=>{
 const s=read('scripts/security/construir_mysql_ci.sh');
 assert.match(s,/GITHUB_EVENT_NAME/);
 assert.match(s,/refs\/heads\/master\|refs\/heads\/release\/sos-20261202-pr173-p05-colaboradores/);
 assert.match(s,/\*\) echo 'REF_PROIBIDA'; exit 10/);
 const w=read('.github/workflows/deploy.yml');
 assert.match(w,/name: Construir e testar MySQL CI isolado, sem gosu nem mysql-shell/);
 assert.match(w,/if: inputs\.modo == 'validar'/);
});
