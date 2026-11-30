import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { execFileSync } from 'node:child_process';
const read = file => readFileSync(file,'utf8');
const prior = file => execFileSync('git',['show',`HEAD:${file}`],{encoding:'utf8'});
const paths = {
  index:'resources/views/fornecedor/index.blade.php',
  create:'resources/views/fornecedor/create.blade.php',
  edit:'resources/views/fornecedor/edit.blade.php',
  show:'resources/views/fornecedor/show.blade.php',
  form:'resources/views/fornecedor/_form.blade.php'
};
const routeNames = s => [...new Set([...s.matchAll(/route\(\s*'([^']+)'/g)].map(x=>x[1]))].sort();
const fieldNames = s => [...s.matchAll(/\bname="([^"]+)"/g)].map(x=>x[1]).sort();
const repeated = (s,token) => s.split(token).length-1;

test('G20 listagem preserva rotas, filtros, paginacao e tabela oficial',()=>{
  const s=read(paths.index),b=prior(paths.index);
  assert.deepEqual(routeNames(s),routeNames(b));
  assert.deepEqual(fieldNames(s).filter(x=>['nome','cnpj'].includes(x)),fieldNames(b).filter(x=>['nome','cnpj'].includes(x)));
  for(const marker of ['table-responsive d-none d-lg-block feux-forn-g20__desktop','feux-forn-g20__mobile d-lg-none', '$fornecedores->total()', '$fornecedores->hasPages()', '$fornecedores->links()']) assert.ok(s.includes(marker),marker);
  assert.match(s,/\$fornecedor->produtos_count/);
  assert.match(s,/\$fornecedor->compras_count/);
});
test('G20 mobile espelha os dados reais e protege exclusao quando ha compras',()=>{
  const s=read(paths.index);
  for(const key of ['fornecedor->nome','fornecedor->cnpj','fornecedor->telefone','fornecedor->email','fornecedor->produtos_count','fornecedor->compras_count']) assert.ok(s.includes(key),key);
  assert.match(s,/route\('fornecedores\.show', \$fornecedor\)/);
  assert.match(s,/route\('fornecedores\.edit', \$fornecedor\)/);
  assert.match(s,/route\('fornecedores\.destroy', \$fornecedor\)/);
  assert.ok(repeated(s,'@if ($fornecedor->compras_count == 0)')>=2);
  assert.ok(repeated(s,"@method('DELETE')")>=2);
  assert.ok(repeated(s,'@csrf')>=2);
  assert.match(s,/Exclusão bloqueada: compras vinculadas/);
});
test('G20 cadastro/edicao preservam rotas, POST, PUT, CSRF e partial',()=>{
  for(const key of ['create','edit']) {
    const s=read(paths[key]),b=prior(paths[key]);
    assert.deepEqual(routeNames(s),routeNames(b));
    assert.deepEqual(fieldNames(s),fieldNames(b));
    for(const token of ['<form','@csrf',"@method('PUT')", "@include('fornecedor._form')", 'data-feux-form="true"']) assert.equal(repeated(s,token),repeated(b,token),`${key}: ${token}`);
    assert.match(s,/feux-forn-g20__toolbar/);
    assert.match(s,/type="submit"/);
  }
});
test('G20 partial preserva nomes, valores old e limites Laravel',()=>{
  const s=read(paths.form),b=prior(paths.form);
  assert.deepEqual(fieldNames(s),fieldNames(b));
  for(const marker of ["old('nome'","old('cnpj'","old('telefone'","old('email'", 'maxlength="255"','maxlength="18"','maxlength="20"',"isset($fornecedor) ? 'Atualizar Fornecedor'"]) assert.ok(s.includes(marker),marker);
  assert.match(s,/autocomplete="organization"/);
  assert.match(s,/autocomplete="email"/);
  assert.match(s,/inputmode="numeric"/);
  assert.match(s,/inputmode="tel"/);
});
test('G20 show preserva vinculos, rotas, acao de excluir e navegacao',()=>{
  const s=read(paths.show),b=prior(paths.show);
  assert.deepEqual(routeNames(s),routeNames(b));
  assert.equal(repeated(s,'<form'),repeated(b,'<form'));
  assert.equal(repeated(s,'@csrf'),repeated(b,'@csrf'));
  assert.equal(repeated(s,"@method('DELETE')"),repeated(b,"@method('DELETE')"));
  for(const marker of ['feux-forn-g20-ficha','feux-forn-g20-vinculos','produtos_count','compras_count',"@if ($fornecedor->compras_count == 0)"]) assert.ok(s.includes(marker),marker);
});
test('G20 SCSS estritamente escopado e importado uma vez',()=>{
  const css=read('resources/scss/_feux_fornecedores_g20.scss');
  const app=read('resources/scss/_app.scss');
  assert.match(css,/\.cadastro\.feux-forn-g20/);
  assert.doesNotMatch(css,/(^|\n)\s*(html|body|table|td|th|\.table-responsive)\s*\{/);
  assert.equal(repeated(app,"@use './_feux_fornecedores_g20.scss';"),1);
});
test('G20 preserva contratos de controlador e escopo somente frontend',()=>{
  const controller=read('app/Http/Controllers/FornecedorController.php');
  assert.match(controller,/withCount\(\['produtos', 'compras'\]\)/);
  assert.match(controller,/if \(\$fornecedor->compras\(\)->exists\(\)\)/);
  assert.match(controller,/CriarFornecedor/);
  assert.match(controller,/AtualizarFornecedor/);
  const doc=read('docs/FEUX_G20_FORNECEDORES_UX.md');
  assert.match(doc,/somente frontend/i);
  assert.match(doc,/QA real/i);
});
