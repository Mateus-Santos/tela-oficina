import {semRotasSociosS01S02} from './helpers/sos-socios-s01s02-rotas-historicas.mjs';
import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { execFileSync } from 'node:child_process';
const root='resources/views/user/';
const read=p=>readFileSync(p,'utf8');
const before=p=>execFileSync('git',['show',`HEAD:${p}`],{encoding:'utf8'});
const count=(s,v)=>s.split(v).length-1;
const routes=s=>[...s.matchAll(/route\(\s*'([^']+)'/g)].map(x=>x[1]).sort();
const names=s=>[...s.matchAll(/<(?:input|select|textarea)\b[^>]*\bname="([^"]+)"/gs)].map(x=>x[1]).sort();
const forms=s=>[...s.matchAll(/<form\b[^>]*>/gs)].map(x=>x[0].replace(/\s+/g,' ')).sort();
const directives=s=>[...s.matchAll(/@(?:csrf|method|forelse|foreach|empty|endforelse|endforeach|livewire)\b/g)].map(x=>x[0]).sort();

test('G27 listagem usa uma unica tabela e um toggle Livewire por usuario',()=>{
 const p=root+'listaruser.blade.php',s=read(p),o=before(p);
 for(const marker of ['<table','<tbody','<thead','@forelse ($users as $user)','@empty','@endforelse','@livewire(',"key('user-status-'.$user->id)"])
  assert.equal(count(s,marker),count(o,marker),marker);
 assert.equal(count(s,'@livewire('),1);
 assert.match(s,/feux-us-g27__table/);
 assert.match(s,/\$users->count\(\)/);
});
test('G27 status, perfil e protecao contra exclusao da propria conta preservados',()=>{
 const p=root+'listaruser.blade.php',s=read(p),o=before(p);
 for(const marker of ["'model' => $user","'field' => 'status'",'@if (! auth()->user()->is($user))','@method(\'DELETE\')',"route('users.destroy', $user)"])
  assert.equal(count(s,marker),count(o,marker),marker);
 assert.deepEqual(forms(s),forms(o));
 assert.deepEqual(directives(s),directives(o));
 const originalG26=execFileSync('git',['show','0074e1b36233762e9ea9db534db8912ebf3c4ec5:'+p],{encoding:'utf8'});
 assert.equal(count(s,"route('users.create')"),count(originalG26,"route('users.create')")+1);
 assert.equal(count(s,"route('users.create')"),count(o,"route('users.create')"));
 assert.deepEqual(routes(s).filter(x=>x!=='users.create'),routes(o).filter(x=>x!=='users.create'));
});
test('G27 cadastro preserva campos, POST, CSRF, validacao e script de mascara',()=>{
 const p=root+'cadastrouser.blade.php',s=read(p),o=before(p);
 assert.deepEqual(names(s),names(o));
 assert.deepEqual(forms(s),forms(o));
 assert.deepEqual(directives(s),directives(o));
 assert.deepEqual(routes(s),routes(o));
 for(const marker of ['@csrf','name="data_nascimento"','name="telefone_1"','name="telefone_2"','name="nome"','name="email"','name="cpf"','name="rg"',"@vite(['resources/js/cadUser.js'])"])
  assert.equal(count(s,marker),count(o,marker),marker);
 assert.doesNotMatch(s,/name="(?:perfil|status|password)"/);
});
test('G27 edicao preserva PUT e perfil somente leitura',()=>{
 const p=root+'editaruser.blade.php',s=read(p),o=before(p);
 assert.deepEqual(names(s),names(o));
 assert.deepEqual(forms(s),forms(o));
 assert.deepEqual(routes(s),routes(o));
 assert.deepEqual(directives(s),directives(o));
 for(const marker of ['@csrf',"@method('PUT')",'disabled',"route('users.update', $user)","@vite(['resources/js/cadUser.js'])"])
  assert.equal(count(s,marker),count(o,marker),marker);
 assert.doesNotMatch(s,/name="(?:perfil|status|password)"/);
});
test('G27 ficha preserva todos os campos e operacoes de endereco',()=>{
 const p=root+'showuser.blade.php',s=read(p),o=before(p);
 assert.deepEqual(names(s),names(o));
 assert.deepEqual(forms(s),forms(o));
 assert.deepEqual(routes(s),routes(o));
 assert.deepEqual(directives(s),directives(o));
 for(const marker of ['@foreach ($enderecos as $endereco)','@if ($enderecos->isEmpty())','@method(\'DELETE\')','/endereco/create/{{ $user->id }}','<table',"'enderecos.edit'","'enderecos.destroy'"])
  assert.equal(count(s,marker),count(o,marker),marker);
 assert.match(s,/feux-us-g27-dados/);
 assert.match(s,/feux-us-g27-enderecos/);
});
test('G27 nao altera controller, permissoes ou componente toggle',()=>{
 const files=['app/Http/Controllers/UserController.php','app/Livewire/ToggleSwitch.php','resources/views/livewire/toggle-switch.blade.php','routes/web.php'];
 for(const p of files) assert.equal(p === 'routes/web.php' ? semRotasSociosS01S02(read(p)) : read(p),p === 'routes/web.php' ? execFileSync('git',['show','8e49735d5180d8703ac93aea961cb9bded74591e:routes/web.php'],{encoding:'utf8'}) : before(p),p);
 for(const p of [root+'listaruser.blade.php',root+'cadastrouser.blade.php',root+'editaruser.blade.php',root+'showuser.blade.php']){
  const s=read(p),o=before(p);
  assert.equal(count(s,'<form'),count(o,'<form'));
  assert.equal(count(s,'@csrf'),count(o,'@csrf'));
  assert.equal(count(s,'@method('),count(o,'@method('));
 }
});
test('G27 SCSS restrito a quatro views com 11 colunas e 10 campos de enderecos',()=>{
 const s=read('resources/scss/_feux_usuarios_g27.scss');
 const app=read('resources/scss/_app.scss');
 assert.equal(count(app,"@use './_feux_usuarios_g27.scss';"),1);
 assert.match(s,/\.cadastro\[data-feux-us-g27\]/);
 assert.match(s,/@media \(max-width: 767\.98px\)/);
 for(let i=1;i<=11;i++)assert.match(s,new RegExp(`td:nth-child\\(${i}\\)::before`));
 for(const p of ['listaruser','cadastrouser','editaruser','showuser'])assert.match(read(root+p+'.blade.php'),/data-feux-us-g27/);
 assert.doesNotMatch(s,/(?:^|\n)\s*(?:body|html|:root|\.table|form|input|button)\s*\{/);
 assert.doesNotMatch(s,/@import\s+.*https?:/);
});
test('G27 documenta nenhuma escalada de acesso e exige QA real',()=>{
 const s=read('docs/FEUX_G27_USUARIOS_UX.md');
 for(const re of [/somente frontend/i,/sem escrita no banco/i,/Livewire/i,/excluir a pr[oó]pria conta/i,/QA real/i,/development/i,/permissões/i])
  assert.match(s,re);
});
test('G27 altera quatro views, estilos, documentacao e testes com correcao legada estrita',()=>{
 const expected=new Set([
  'resources/views/user/listaruser.blade.php','resources/views/user/cadastrouser.blade.php',
  'resources/views/user/editaruser.blade.php','resources/views/user/showuser.blade.php',
  'resources/scss/_app.scss','resources/scss/_feux_usuarios_g27.scss',
  'tests/js/feux-g27-usuarios-ux.test.mjs','tests/js/feux-lote01-multimodulos.test.mjs',
  'docs/FEUX_G27_USUARIOS_UX.md']);
 const base='0074e1b36233762e9ea9db534db8912ebf3c4ec5';
 const commit='f96237d1ef03ba9dc6725bb87f5a7756c8f10f2d';
 const parent=execFileSync('git',['rev-parse',commit+'^'],{encoding:'utf8'}).trim();
 assert.equal(parent,base,'G27 deve ser filho direto do G26');
 const changed=execFileSync('git',['diff','--name-only',base,commit],{encoding:'utf8'}).trim().split('\n').filter(Boolean);
 assert.deepEqual(new Set(changed),expected,'escopo historico do commit G27');
});
