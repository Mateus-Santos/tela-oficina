import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { execFileSync } from 'node:child_process';
const read = file => readFileSync(file,'utf8');
const old = file => execFileSync('git',['show',`HEAD:${file}`],{encoding:'utf8'});
const prefix='resources/views/financeiro/formas_pagamento/';
const paths={index:prefix+'index.blade.php',create:prefix+'create.blade.php',edit:prefix+'edit.blade.php',show:prefix+'show.blade.php'};
const routes = s => [...new Set([...s.matchAll(/route\(\s*'([^']+)'/g)].map(m=>m[1]))].sort();
const fields = s => [...s.matchAll(/\bname="([^"]+)"/g)].map(m=>m[1]).sort();
const count = (s,x) => s.split(x).length - 1;

test('G21 lista corrige marcadores Markdown e preserva rotas e paginacao',()=>{
  const s=read(paths.index),prev=old(paths.index);
  assert.doesNotMatch(s,/^```/m);
  assert.deepEqual(routes(s),routes(prev));
  assert.match(s,/\$formasPagamento->hasPages\(\)/);
  assert.match(s,/\$formasPagamento->links\(\)/);
  assert.match(s,/\$formasPagamento->total\(\)/);
  assert.match(s,/table-responsive d-none d-lg-block feux-fp-g21__desktop/);
  assert.match(s,/feux-fp-g21__mobile d-lg-none/);
});
test('G21 cards mobile respeitam status real, data e rotas oficiais',()=>{
  const s=read(paths.index);
  for(const part of ['$formaPagamento->nome','$formaPagamento->id','$formaPagamento->ativo','$formaPagamento->created_at']) assert.ok(s.includes(part),part);
  assert.match(s,/route\('formas-pagamento\.edit', \$formaPagamento\)/);
  assert.match(s,/route\('formas-pagamento\.destroy', \$formaPagamento\)/);
  assert.ok(count(s,"@method('DELETE')")>=2);
  assert.ok(count(s,'@csrf')>=2);
  assert.ok(count(s,'onsubmit="return confirm(')>=2);
});
test('G21 criar/editar preservam POST, CSRF, PUT e campos enviados',()=>{
  for(const key of ['create','edit']){
    const s=read(paths[key]),prev=old(paths[key]);
    assert.deepEqual(routes(s),routes(prev),key);
    assert.deepEqual(fields(s),fields(prev),key);
    for(const x of ['<form','@csrf',"@method('PUT')",'name="nome"','name="ativo"']) assert.equal(count(s,x),count(prev,x),`${key} ${x}`);
    assert.match(s,/id="feux-fp-g21-form"/);
    assert.match(s,/type="submit" form="feux-fp-g21-form"/);
    assert.match(s,/feux-fp-g21__nav/);
  }
});
test('G21 preserva valores, selecao ativo/inativo e limites de validacao',()=>{
  const c=read(paths.create),e=read(paths.edit);
  for(const x of ["old('nome')","old('ativo', '1')","old('ativo') === '0'",'maxlength="255"','required']) assert.ok(c.includes(x),x);
  for(const x of ["old('nome', $formaPagamento->nome)","old('ativo', $formaPagamento->ativo ? '1' : '0')",'maxlength="255"','required']) assert.ok(e.includes(x),x);
  assert.match(e,/@method\('PUT'\)/);
});
test('G21 ficha preserva informacoes e formularios sem API nova',()=>{
  const s=read(paths.show),prev=old(paths.show);
  assert.deepEqual(routes(s),routes(prev));
  for(const x of ['created_at','updated_at','$formaPagamento->ativo','feux-fp-g21-dados','feux-fp-g21-historico']) assert.ok(s.includes(x),x);
  for(const x of ['<form','@csrf',"@method('DELETE')"]) assert.equal(count(s,x),count(prev,x));
});
test('G21 SCSS escopado sem regras globais e import unico',()=>{
  const css=read('resources/scss/_feux_formas_pagamento_g21.scss');
  const app=read('resources/scss/_app.scss');
  assert.match(css,/\.cadastro\.feux-fp-g21\s*\{/);
  assert.doesNotMatch(css,/(?:^|\n)\s*(?:html|body|table|td|th|\.table-responsive)\s*\{/);
  assert.equal(count(app,"@use './_feux_formas_pagamento_g21.scss';"),1);
});
test('G21 backend preserva status e validacao unica; docs exigem QA',()=>{
  const ctrl=read('app/Http/Controllers/FormaPagamentoController.php');
  const store=read('app/Http/Requests/StoreFormaPagamentoRequest.php');
  const update=read('app/Http/Requests/UpdateFormaPagamentoRequest.php');
  const doc=read('docs/FEUX_G21_FORMAS_PAGAMENTO_UX.md');
  assert.match(ctrl,/paginate\(15\)/);
  assert.match(store,/unique:formas_pagamento,nome/);
  assert.match(update,/Rule::unique\('formas_pagamento', 'nome'\)/);
  assert.match(store,/'boolean'/);
  assert.match(doc,/somente frontend/i);
  assert.match(doc,/QA real/i);
});
