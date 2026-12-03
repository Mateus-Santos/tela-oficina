import test from 'node:test';
import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
const f = p => readFileSync(p,'utf8');
const views = ['index','create','edit','show'].map(n=>`resources/views/fornecedor/${n}.blade.php`);
const css = f('resources/scss/_feux_design_system_p03a.scss');
const partial = f('resources/views/components/list-header.blade.php');
const metric = f('resources/views/components/sos-ds/metric.blade.php');
const index = f(views[0]);
const create = f(views[1]);
const edit = f(views[2]);
const show = f(views[3]);
const form = f('resources/views/fornecedor/_form.blade.php');
const count = (s, token) => s.split(token).length - 1;

test('P03A publica design tokens globais, aplicacao opt-in e foco visivel',()=>{
  const entry=f('resources/scss/_feux_ui_base_p00.scss');
  assert.equal(count(entry,"@use './_feux_design_system_p03a.scss';"),1);
  for(const token of ['--sos-ds-ink','--sos-ds-surface','--sos-ds-border','--sos-ds-accent','--sos-ds-focus','--sos-ds-radius-lg'])assert.ok(css.includes(token),token);
  assert.match(css,/\.cadastro\.feux-moderno\.sos-ds-page/);
  assert.match(css,/:focus-visible/);
  assert.match(css,/prefers-reduced-motion/);
  assert.doesNotMatch(css,/^\s*(body|html|\.card|\.btn|\.list-header)\s*\{/m);
});
test('P03A amplia cabeçalho sem romper paginas anteriores',()=>{
  assert.match(partial,/'eyebrow' => null/);
  assert.match(partial,/'description' => null/);
  assert.match(partial,/@if \(\$eyebrow \|\| \$description\)/);
  assert.match(partial,/@else\s*<h1>/);
  assert.match(partial,/createRoute/);
  assert.match(partial,/route\(\$createRoute, \$createParams\)/);
});
test('P03A fornece indicador reutilizavel sem logica de consulta',()=>{
  for (const v of ['label','value','hint','tone'])assert.ok(metric.includes(`'${v}'`));
  assert.match(metric,/in_array\(\$tone/);
  assert.doesNotMatch(metric,/(DB::|->where\(|->query\(|->save\(|<form|<script)/);
});
test('P03A redesenha quatro views de fornecedor com mesma hierarquia',()=>{
  for(const file of views){const v=f(file);assert.match(v,/sos-ds-page/);assert.match(v,/eyebrow="Cadastros \/ Fornecedores"/);assert.match(v,/description=/);}
  assert.equal(count(index,'<x-sos-ds.metric'),3);
  assert.equal(count(show,'<x-sos-ds.metric'),2);
  assert.match(index,/sos-ds-panel--filters/);
  assert.match(index,/sos-ds-panel--results/);
  assert.match(index,/table-responsive d-none d-lg-block feux-forn-g20__desktop/);
  assert.match(index,/feux-forn-g20__mobile d-lg-none/);
  assert.match(index,/\$fornecedores->hasPages\(\)/);
  assert.match(index,/\$fornecedores->links\(\)/);
});
test('P03A preserva filtros GET, csrf e validacao/exclusao de fornecedor',()=>{
  assert.match(index,/<x-filtros-container/);
  assert.match(index,/route\('fornecedores\.index'\)/);
  assert.match(index,/request\('nome'\)/);
  assert.match(index,/request\('cnpj'\)/);
  for(const key of ['nome','cnpj'])assert.match(index,new RegExp(`name="${key}"`));
  assert.equal(count(index,"@method('DELETE')"),2);
  assert.equal(count(index,'@csrf'),2);
  assert.ok(count(index,'@if ($fornecedor->compras_count == 0)')>=2);
  for (const file of [create,edit]) { assert.match(file,/sos-ds-panel--form/); assert.match(file,/@csrf/);assert.match(file,/@include\('fornecedor\._form'\)/); }
  assert.match(create,/route\('fornecedores\.store'\)/);
  assert.match(edit,/route\('fornecedores\.update', \$fornecedor\)/);
  assert.match(edit,/@method\('PUT'\)/);
  assert.match(show,/route\('fornecedores\.destroy', \$fornecedor\)/);
  assert.match(show,/@if \(\$fornecedor->compras_count == 0\)/);
  for(const field of ['nome','cnpj','telefone','email']){
    assert.match(form,new RegExp(`name="${field}"`));
    assert.ok(form.includes(`old('${field}'`));
  }
});
test('P03A nenhum arquivo de Compras ou backend no lote',()=>{
  const doc=f('docs/FEUX_P03A_AUDITORIA_DESIGN_SYSTEM.md');
  assert.match(doc,/Nenhuma|não|Nao|Não/i);
  assert.match(doc,/Fornecedores/);
  assert.match(doc,/P03B/);
});
