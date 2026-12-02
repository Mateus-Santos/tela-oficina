import {semRotasSociosS01S02} from './helpers/sos-socios-s01s02-rotas-historicas.mjs';
import test from 'node:test';
import assert from 'node:assert/strict';
import {fonteAntesP05} from './helpers/sos-notas-p05-historico.mjs';
import { readFileSync } from 'node:fs';
import { execFileSync } from 'node:child_process';

const read = path => readFileSync(path,'utf8');
// O histórico do lote P03E é localizado pelo documento introduzido no commit.
// Assim, P03F e lotes futuros não alteram a referência dos contratos P03E.
const p03eCommit=execFileSync('git',['log','-1','--format=%H','HEAD','--','docs/FEUX_P03E_USUARIOS_FORMAS_PAGAMENTO.md'],{encoding:'utf8'}).trim();
const p03eCommitted=/^[a-f0-9]{40}$/.test(p03eCommit);
const baseRef=p03eCommitted?`${p03eCommit}^`:'HEAD';
const prev = path => execFileSync('git',['show',`${baseRef}:${path}`],{encoding:'utf8'});
const count = (s,t) => s.split(t).length - 1;
const routes = s => [...s.matchAll(/route\(\s*'([^']+)'/g)].map(m=>m[1]).sort();
const names = s => [...s.matchAll(/\bname="([^"]+)"/g)].map(m=>m[1]).sort();
const forms = s => [...s.matchAll(/<form\b[^>]*>/gs)].map(x=>x[0].replace(/\s+/g,' ')).sort();
const directives = s => [...s.matchAll(/@(?:csrf|method|forelse|foreach|empty|endforelse|endforeach|livewire)\b/g)].map(x=>x[0]).sort();
const payment = ['index','create','edit','show'].map(f=>`resources/views/financeiro/formas_pagamento/${f}.blade.php`);
const users = ['listaruser','cadastrouser','editaruser','showuser'].map(f=>`resources/views/user/${f}.blade.php`);
const all = [...payment,...users];

// As comparacoes sao com o commit P03D local: os formularios e as operacoes
// ja homologados nao podem ser alterados por um redesenho visual P03E.
test('P03E: oito telas com cabeçalho, hierarquia e tokens compartilhados',()=>{
  for(const path of all){
    const s=read(path);
    assert.match(s,/sos-ds-page sos-ds-p03e sos-ds-p03e--(?:payment|user) sos-ds-p03e--(?:list|form|detail)/,path);
    assert.match(s,/<header class="list-header sos-ds-p03e__hero">/,path);
    assert.match(s,/sos-ds-heading__eyebrow/,path);
    assert.match(s,/sos-ds-heading__description/,path);
    if(!path.endsWith('/formas_pagamento/index.blade.php')) assert.match(s,/sos-ds-p03e__nav/,path);
  }
});
test('P03E: rotas, fields, forms, csrf, métodos e laços preservados',()=>{
  for(const path of all){
    const s=read(path),o=prev(path);
    assert.deepEqual(routes(s),routes(o),`routes ${path}`);
    assert.deepEqual(names(s),names(o),`names ${path}`);
    assert.deepEqual(forms(s),forms(o),`forms ${path}`);
    assert.deepEqual(directives(s),directives(o),`directives ${path}`);
    for(const m of ['<form','</form>','@csrf',"@method('DELETE')","@method('PUT')",'onsubmit="return confirm(', '@vite(', '<button', 'type="submit"'])
      assert.equal(count(s,m),count(o,m),`${path}: ${m}`);
  }
});
test('P03E: Formas de Pagamento não cria rota Show nem ações ou dados artificiais',()=>{
  for(const path of payment){
    const s=read(path),o=prev(path);
    for(const mark of ['$formaPagamento->ativo','formas-pagamento']){
      if(o.includes(mark))assert.ok(s.includes(mark),`${path} ${mark}`);
    }
  }
  const index=read(payment[0]);
  assert.match(index, /\$formasPagamento->total\(\)/);
  assert.match(index, /\$formasPagamento->hasPages\(\)/);
  assert.match(index, /\$formasPagamento->links\(\)/);
  assert.match(index, /table-responsive d-none d-lg-block feux-fp-g21__desktop/);
  assert.match(index, /feux-fp-g21__mobile d-lg-none/);
  assert.doesNotMatch(index, /route\('formas-pagamento\.show'/);
});
test('P03E: Usuários não duplica Livewire nem permite escalada de perfil ou alteração silenciosa',()=>{
  const index=read(users[0]),old=prev(users[0]);
  assert.equal(count(index,'@livewire('),1);
  assert.equal(count(index,'@livewire('),count(old,'@livewire('));
  for(const m of ["'model' => $user","'field' => 'status'",'@if (! auth()->user()->is($user))'])
    assert.equal(count(index,m),count(old,m),m);
  for(const path of users.slice(1,3)){
    const s=read(path);
    assert.doesNotMatch(s,/name="(?:perfil|status|password)"/);
    assert.match(s, /data-feux-us-g27/);
  }
  assert.match(read(users[3]),/feux-us-g27-enderecos/);
});
test('P03E: CSS opt-in não oculta operações e herda design global',()=>{
  const css=read('resources/scss/_feux_design_system_p03e.scss');
  const shared=read('resources/scss/_feux_ui_base_p00.scss');
  assert.match(css,/^\.cadastro\.feux-moderno\.sos-ds-page\.sos-ds-p03e\s*\{/m);
  for(const t of ['--sos-ds-border','--sos-ds-surface','--sos-ds-focus','--sos-ds-ink']) assert.ok(css.includes(t),t);
  for(const m of ['focus-visible','prefers-reduced-motion','@media (max-width: 767.98px)','@media (max-width: 420px)']) assert.ok(css.includes(m),m);
  assert.doesNotMatch(css,/(?:display\s*:\s*none|visibility\s*:\s*hidden|pointer-events\s*:\s*none)/);
  assert.equal(count(shared,"@use './_feux_design_system_p03e.scss';"),1);
});
test('P03E: diff restrito a Formas de Pagamento, Usuários, CSS e contratos',()=>{
  const paths=p03eCommitted
    ?execFileSync('git',['diff','--name-only',`${p03eCommit}^`,p03eCommit],{encoding:'utf8'}).split('\n').filter(Boolean)
    :execFileSync('git',['status','--porcelain','--untracked-files=all'],{encoding:'utf8'}).split('\n').filter(Boolean).map(s=>s.slice(3));
  assert.ok(paths.length>=10,paths.join('\n'));
  const allowed=new Set([...all,'resources/scss/_feux_design_system_p03e.scss','resources/scss/_feux_ui_base_p00.scss','tests/js/feux-p03d-financeiro-design-system.test.mjs','tests/js/feux-g29-perfil-ux.test.mjs','tests/js/feux-p01a-montadoras-vue.test.mjs','tests/js/feux-p01b-perfil-vue.test.mjs','tests/js/feux-p03e_usuarios_formas_design_system.test.mjs','docs/FEUX_P03E_USUARIOS_FORMAS_PAGAMENTO.md','docs/FEUX_P03E_MATRIZ_QA.md']);
  for(const path of paths)assert.ok(allowed.has(path),`fora do escopo: ${path}`);
  for(const path of ['app/Http/Controllers/UserController.php','app/Http/Controllers/FormaPagamentoController.php','routes/web.php','resources/views/livewire/toggle-switch.blade.php','resources/js/notas/vue/NotasApp.vue','resources/views/compra/show.blade.php']) assert.equal(path === 'routes/web.php' ? semRotasSociosS01S02(read(path)) : fonteAntesP05(path, read(path)),prev(path),path);
});
