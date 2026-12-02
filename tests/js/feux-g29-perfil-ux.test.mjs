import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { execFileSync } from 'node:child_process';
const p='resources/views/user/perfil.blade.php';
const file=x=>readFileSync(x,'utf8');
const before=x=>execFileSync('git',['show',`HEAD:${x}`],{encoding:'utf8'});
const s=file(p), original=before(p);
const count=(s,x)=>s.split(x).length-1;
const names=s=>[...s.matchAll(/\bname="([^"\n]+)"/g)].map(m=>m[1]).sort();
const routes=s=>[...s.matchAll(/route\(\s*'([^']+)'/g)].map(m=>m[1]).sort();
const inputIds=s=>[...s.matchAll(/\bid="([^"\n]+)"/g)].map(m=>m[1]).filter(x=>!x.startsWith('feux-pf-g29')).sort();

test('G29 modifica somente Meu Perfil e nao a administracao de usuarios',()=>{
 assert.match(s, /data-feux-perfil-g29/);
 // P03E modernizou a administracao depois do G29; conferir os contratos
 // em vez de exigir bytes identicos nas quatro telas redesenhadas.
 for(const f of ['resources/views/user/listaruser.blade.php','resources/views/user/cadastrouser.blade.php','resources/views/user/editaruser.blade.php','resources/views/user/showuser.blade.php']) {
  assert.deepEqual(routes(file(f)),routes(before(f)),f);
  assert.deepEqual(names(file(f)),names(before(f)),f);
  for(const marker of ['<form','@csrf','@method(','@livewire('])
   assert.equal(count(file(f),marker),count(before(f),marker),`${f} ${marker}`);
 }
 assert.equal(file('resources/views/portal-cliente/notas/index.blade.php'),before('resources/views/portal-cliente/notas/index.blade.php'));
});

test('G29 mantem unico formulario PUT oficial, CSRF e validacoes originais',()=>{
 assert.deepEqual(routes(s),routes(original));
 assert.deepEqual(names(s),names(original));
 assert.deepEqual(inputIds(s),inputIds(original));
 assert.equal(count(s,'<form'),count(original,'<form'));
 assert.equal(count(s,'@csrf'),count(original,'@csrf'));
 assert.equal(count(s,"@method('PUT')"),count(original,"@method('PUT')"));
 assert.match(s, /route\('perfil\.update'\)/);
 assert.match(s, /@error|\$errors->any\(\)/);
});

test('G29 preserva todos os campos pessoais e old() existentes',()=>{
 for (const k of ['nome','email','cpf','rg','telefone_1','telefone_2','data_nascimento']) {
  assert.equal(count(s,`name="${k}"`),count(original,`name="${k}"`),k);
  assert.equal(count(s,`id="${k}"`),count(original,`id="${k}"`),k);
  assert.ok(s.includes(`'${k}'`), k);
 }
 assert.equal(count(s,'old('),count(original,'old('));
 assert.equal(count(s,'required'),count(original,'required'));
});

test('G29 perfil de acesso permanece somente leitura sem elevacao de privilegios',()=>{
 assert.match(s,/value="\{\{ ucfirst\(\$user->perfil\) \}\}"\s+disabled/);
 assert.match(s,/O perfil de acesso não pode ser alterado nesta tela/);
 for (const k of ['perfil','status','pontos','password','is_admin']) assert.doesNotMatch(s,new RegExp(`name="${k}"`));
 assert.equal(count(s,'disabled'),count(original,'disabled'));
 assert.equal(count(s,'type="submit"'),count(original,'type="submit"'));
});

test('G29 atalhos internos apontam para secoes existentes uma unica vez',()=>{
 for(const k of ['identidade','contato','acesso','salvar']) {
   assert.equal(count(s,`id="feux-pf-g29-${k}"`),1,k);
   assert.equal(count(s,`href="#feux-pf-g29-${k}"`),1,k);
 }
 assert.equal(count(s,'feux-pf-g29__secao'),3);
 assert.match(s,/aria-label="Navegação do meu perfil"/);
});

test('G29 nao duplica botoes, formulários, JS, links ou ações de atualizacao',()=>{
 for (const x of ['<button','<form',"route('perfil.update')",'@method('])
  assert.equal(count(s,x),count(original,x),x);
 const antesP01B = execFileSync('git', ['show', '551780dec0e35dc97f323b7251abcebae1b85ffc:resources/views/user/perfil.blade.php'], {encoding:'utf8'});
 assert.equal(count(s,'@vite('),count(original,'@vite('),'sem nova entrada Vue apos P01B');
 assert.equal(count(s,'@vite('),count(antesP01B,'@vite(')+1,'P01B adicionou exatamente uma entrada Vue');
 assert.match(s,/@vite\('resources\/js\/perfil\/vue\/main\.js'\)/);
 assert.doesNotMatch(s,/fetch\(|wire:click|onclick=|localStorage|sessionStorage/);
 assert.match(s,/@vite\(\['resources\/js\/cadUser\.js'\]\)/);
});

test('G29 respeita controllers, requests e middleware de autorizacao existentes',()=>{
 for(const p of ['app/Http/Controllers/UserController.php','app/Http/Requests/Usuario/UpdatePerfilRequest.php','app/Models/User.php','resources/views/livewire/toggle-switch.blade.php'])
  assert.equal(file(p),before(p),p);
 const c=file('app/Http/Controllers/UserController.php');
 assert.match(c,/public function atualizarPerfil/);
 assert.match(c,/\$request->validated\(\)/);
 assert.match(c,/route\('perfil'\)/);
 const req=file('app/Http/Requests/Usuario/UpdatePerfilRequest.php');
 assert.doesNotMatch(req,/['"](?:perfil|status|pontos)['"]\s*=>/);
});

test('G29 CSS isolado no perfil nao muda classes globais',()=>{
 const css=file('resources/scss/_feux_perfil_g29.scss');
 const app=file('resources/scss/_app.scss');
 assert.match(app,/@use '\.\/_feux_perfil_g29\.scss';/);
 assert.match(css,/section\.feux-pf-g29\[data-feux-perfil-g29\]/);
 assert.match(css,/@media \(max-width: 575\.98px\)/);
 assert.match(css,/min-height: 2\.75rem/);
 assert.match(css,/:focus-visible/);
 assert.match(css,/prefers-reduced-motion/);
 assert.doesNotMatch(css,/^(?:body|html|\.container|input|\.btn|\.form-control)\s*\{/gm);
});

test('G29 documenta privacidade, sem escrita no banco e QA real',()=>{
 const doc=file('docs/FEUX_G29_PERFIL_UX.md');
 assert.match(doc,/G28/);
 assert.match(doc,/sem escrita no banco/i);
 assert.match(doc,/QA real/i);
 assert.match(doc,/status|permissões/i);
 assert.match(doc,/sem deploy/i);
});
