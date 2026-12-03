import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync as read } from 'node:fs';
import { execFileSync } from 'node:child_process';
const listar = read('resources/views/montadora/listarmontadora.blade.php','utf8');
const criar = read('resources/views/montadora/cadastromontadora.blade.php','utf8');
const editar = read('resources/views/montadora/editarmontadora.blade.php','utf8');
const campos = read('resources/views/montadora/_form.blade.php','utf8');
const css = read('resources/scss/_feux_montadoras_g17.scss','utf8');
const app = read('resources/scss/_app.scss','utf8');
const controller = read('app/Http/Controllers/MontadoraController.php','utf8');
const store = read('app/Http/Requests/StoreMontadoraRequest.php','utf8');
const update = read('app/Http/Requests/UpdateMontadoraRequest.php','utf8');

test('G17 listagem: busca GET, filtros e paginacao oficiais preservados',()=>{
  for(const t of ["route('montadoras.index')", 'create-route="montadoras.create"',
    'name="nome"', "request('nome')", '$montadoras->total()',
    '$montadoras->links()', '$montadoras->hasPages()', "route('veiculos.index')"])
    assert.ok(listar.includes(t),t);
});
test('G17 listagem: cards mobile, tabela desktop, operacoes seguras',()=>{
  assert.match(listar,/feux-montadoras-g17__mobile d-lg-none/);
  assert.match(listar,/feux-montadoras-g17__desktop d-none d-lg-block/);
  assert.match(listar,/@forelse \(\$montadoras as \$montadora\)/);
  assert.match(listar,/onsubmit="return confirm\('Tem certeza que deseja excluir esta Montadora\?'\);"/);
  // Validar o contrato original G17, sem contar props de montagem Vue como
  // formularios extras: o fallback mantem no minimo ambas as acoes.
  const base = execFileSync('git', ['show', '2f7187587d2d118e5a23fb6084860ee8c86ced4c:resources/views/montadora/listarmontadora.blade.php'], { encoding: 'utf8' });
  const actions = [
    /route\('montadoras\.destroy', \$montadora->id\)/g,
    /@method\('DELETE'\)/g,
    /@csrf/g,
  ];
  for (const token of actions) {
    assert.equal((base.match(token) || []).length, 2, 'G17 possuia duas acoes no fallback');
    assert.ok((listar.match(token) || []).length >= 2, 'P01A removeu uma acao do fallback: ' + token);
  }
});
test('G17 formulario unico: cria e edita usando Requests existentes',()=>{
  for(const view of [criar, editar]){
    assert.match(view,/@include\('montadora\._form'/);
    assert.match(view,/data-feux-montadora-form/);
    assert.match(view,/feux-moderno feux-montadoras-g17/);
    assert.match(view,/@csrf/);
    assert.match(view,/@vite\(\['resources\/js\/validateForm\.js'\]\)/);
    assert.equal((view.match(/<form\b/g)||[]).length,1);
  }
  assert.match(criar,/route\('montadoras\.store'\)/);
  assert.match(editar,/route\('montadoras\.update', \$montadora->id\)/);
  assert.match(editar,/@method\('PUT'\)/);
  assert.match(criar,/Cadastrar montadora/);
  assert.match(editar,/Salvar alterações/);
});
test('G17 contrato: campo nome, old e unicidade preservados',()=>{
  assert.match(campos,/name="nome"/);
  assert.match(campos,/id="nome"/);
  assert.match(campos,/maxlength="255" required/);
  assert.match(campos,/old\('nome', \$montadoraAtual\?->nome\)/);
  assert.match(campos,/@error\('nome'\)/);
  assert.match(store,/'unique:montadoras,nome'/);
  assert.match(update,/Rule::unique\('montadoras', 'nome'\)/);
  assert.match(controller,/Montadora::create\(\$request->validated\(\)\)/);
  assert.match(controller,/\$montadora->update\(\$request->validated\(\)\)/);
  assert.match(controller,/if \(\$montadora->veiculos\(\)->exists\(\)\)/);
});
test('G17 remove markdown acidental do Blade e isola visual',()=>{
  for(const text of [listar,criar,editar]) assert.doesNotMatch(text,/^```/m);
  assert.match(css,/\.cadastro\.feux-montadoras-g17\s*\{/);
  assert.match(css,/@media\(max-width:767\.98px\)/);
  assert.match(app,/_feux_montadoras_g17\.scss/);
  assert.match(app,/_feux_veiculos_g16\.scss/);
  assert.doesNotMatch(css,/^\s*(?:html|body|table|form|button)\s*\{/m);
});
