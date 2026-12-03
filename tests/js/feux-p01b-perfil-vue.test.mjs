import {semRotasSociosS01S02} from './helpers/sos-socios-s01s02-rotas-historicas.mjs';
import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { execFileSync } from 'node:child_process';
const read = p => readFileSync(p, 'utf8');
const previous = p => execFileSync('git', ['show', `HEAD:${p}`], {encoding:'utf8'});
const view='resources/views/user/perfil.blade.php';
const blade=read(view), before=previous(view);
const main=read('resources/js/perfil/vue/main.js');
const vue=read('resources/js/perfil/vue/PerfilApp.vue');
const css=read('resources/css/perfil/vue.css');
const count=(s,part)=>s.split(part).length-1;

test('P01B monta componente Vue real sem mudar o contrato de perfil',()=>{
 assert.match(main,/createApp\(PerfilApp/);
 assert.match(vue,/<script setup>/);
 assert.match(blade,/data-feux-perfil-vue hidden/);
 assert.match(blade,/@vite\('resources\/js\/perfil\/vue\/main\.js'\)/);
 assert.match(read('vite.config.js'),/resources\/js\/perfil\/vue\/main\.js/);
});
test('P01B preserva POST PUT token CSRF e formulario de fallback intacto',()=>{
 const original=before.split("    @vite(['resources/js/cadUser.js'])")[0];
 assert.match(blade,/route\('perfil\.update'\)/);
 for(const p of ["@csrf", "@method('PUT')", 'type="submit"', "old(", 'name="nome"', 'name="email"'])
  assert.equal(count(blade,p),count(before,p),p);
 assert.match(main,/input\[name="_token"\]/);
 assert.match(main,/method !== 'PUT'/);
 assert.match(vue,/:action="action" method="POST"/);
 assert.match(vue,/name="_method" value="PUT"/);
 assert.match(vue,/name="_token" :value="csrf"/);
 assert.ok(original.length>0);
});
test('P01B preserva exatamente os sete nomes de campos permitidos',()=>{
 for(const name of ['nome','email','cpf','rg','telefone_1','telefone_2','data_nascimento']){
  assert.equal(count(blade,`name="${name}"`),count(before,`name="${name}"`),name);
  assert.ok(main.includes(`'${name}'`),name);
 }
 assert.doesNotMatch(vue,/name="(?:perfil|status|is_admin|password)"/);
 assert.match(vue,/:name="name"/);
});
test('P01B aplica mascaras sem alterar processamento Laravel',()=>{
 for(const s of ['cpf','rg','telefone_1','telefone_2']) assert.ok(vue.includes(s));
 assert.match(vue,/function masked\(/);
 assert.match(vue,/event\.target\.value = next/);
 assert.match(main,/fields\.some\(field => !field\)/);
 const req=read('app/Http/Requests/Usuario/UpdatePerfilRequest.php');
 assert.equal(req,previous('app/Http/Requests/Usuario/UpdatePerfilRequest.php'));
 assert.match(req,/prepareForValidation/);
});
test('P01B Vue e fallback: so oculta nativo depois de montar',()=>{
 const mount=main.indexOf('app.mount(root)');
 assert.ok(mount>=0 && main.indexOf('fallback.hidden = true')>mount);
 assert.match(main,/catch \(error\)/);
 assert.match(main,/root.hidden = false/);
 assert.match(main,/querySelector\('form\.feux-pf-g29__form'\)/);
 assert.doesNotMatch(main,/fetch\(|axios\.|preventDefault\(/);
});
test('P01B mantem atalhos G29 navegando para seções visiveis',()=>{
 for(const id of ['identidade','contato','acesso','salvar']){
  assert.ok(blade.includes(`href="#feux-pf-g29-${id}"`));
  assert.ok(main.includes(`'${id}'`));
  assert.ok(vue.includes(id==='salvar'?'id="feux-pf-g29-salvar"':"`feux-pf-g29-${group.id}`"));
 }
});
test('P01B tipografia clara e estilos escopados por tela',()=>{
 assert.match(css,/\.sos-vue-perfil__label/);
 assert.match(css,/font-size: 1rem/);
 assert.match(css,/min-height: 44px/);
 assert.match(css,/:focus-visible/);
 assert.match(css,/@media\(max-width: 680px\)/);
 assert.doesNotMatch(css,/^(?:body|html|\.cadastro|\.form-label|input)\s*\{/m);
});
test('P01B sem mudancas nas regras de seguranca e autorizacao',()=>{
 for(const f of ['app/Http/Controllers/UserController.php','app/Http/Requests/Usuario/UpdatePerfilRequest.php','routes/web.php'])
  assert.equal(f === 'routes/web.php' ? semRotasSociosS01S02(read(f)) : read(f),f === 'routes/web.php' ? execFileSync('git',['show','8e49735d5180d8703ac93aea961cb9bded74591e:routes/web.php'],{encoding:'utf8'}) : previous(f),f);
 // A lista de usuarios recebeu o redesign P03E; suas operacoes originais
 // permanecem protegidas por G27 e P03E, sem afetar o perfil pessoal.
 const users='resources/views/user/listaruser.blade.php';
 const routeNames=s=>[...s.matchAll(/route\(\s*'([^']+)'/g)].map(m=>m[1]).sort();
 assert.deepEqual(routeNames(read(users)),routeNames(previous(users)));
 assert.match(vue,/:value="perfil" disabled/);
});
test('P01B documenta fallback, QA real e limite de migracao',()=>{
 const doc=read('docs/FEUX_VUE_P01B_PERFIL.md');
 assert.match(doc,/Vue 3/);
 assert.match(doc,/Blade/);
 assert.match(doc,/QA real/);
 assert.match(doc,/sem deploy/i);
 assert.match(doc,/permissões/);
});
