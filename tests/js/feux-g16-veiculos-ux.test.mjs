import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync as read } from 'node:fs';
const listar = read('resources/views/veiculo/listarveiculo.blade.php','utf8');
const criar = read('resources/views/veiculo/cadastroveiculos.blade.php','utf8');
const editar = read('resources/views/veiculo/editarveiculos.blade.php','utf8');
const campos = read('resources/views/veiculo/_form.blade.php','utf8');
const css = read('resources/scss/_feux_veiculos_g16.scss','utf8');
const app = read('resources/scss/_app.scss','utf8');
const backend = read('app/Http/Controllers/VeiculoController.php','utf8');
const storeRequest = read('app/Http/Requests/StoreVeiculoRequest.php','utf8');
const updateRequest = read('app/Http/Requests/UpdateVeiculoRequest.php','utf8');

test('G16: listagem preserva filtros, paginacao e rotas oficiais', () => {
  for (const token of ["route('veiculos.index')", "route('veiculos.edit', $veiculo->id)",
    "route('veiculos.destroy', $veiculo->id)", 'id="filtros-veiculos"',
    'name="veiculo"', 'name="montadora"', '$veiculos->links()', '@csrf', "@method('DELETE')"])
    assert.ok(listar.includes(token), token);
  assert.match(listar, /\$veiculos->total\(\)/);
  assert.match(listar, /@foreach \(\$veiculos as \$veiculo\)/);
});
test('G16: cartoes moveis e tabela desktop com exclusao protegida', () => {
  assert.match(listar, /feux-veiculos-g16__mobile d-lg-none/);
  assert.match(listar, /feux-veiculos-g16__desktop d-none d-lg-block/);
  assert.match(listar, /class="feux-veiculos-g16__card"/);
  assert.match(listar, /onsubmit="return confirm\('Tem certeza que deseja excluir este veículo\?'\);"/);
  assert.match(listar, /aria-label="Excluir veículo #/);
});
test('G16: criar e editar usam um formulario compartilhado e metodos originais', () => {
  for (const s of [criar, editar]) {
    assert.match(s, /@include\('veiculo\._form'/);
    assert.match(s, /feux-moderno feux-veiculos-g16/);
    assert.match(s, /data-feux-veiculo-form/);
    assert.match(s, /@csrf/);
    assert.match(s, /resources\/js\/validateForm\.js/);
    assert.equal((s.match(/<form\b/g)||[]).length,1);
  }
  assert.match(criar, /route\('veiculos\.store'\)/);
  assert.match(editar, /route\('veiculos\.update', \$veiculo->id\)/);
  assert.match(editar, /@method\('PUT'\)/);
  assert.match(criar, /Cadastrar veículo/);
  assert.match(editar, /Salvar alterações/);
});
test('G16: validação e preenchimento nao alteram contrato', () => {
  for (const id of ['montadora_id','nome']) {
    assert.match(campos, new RegExp(`name="${id}"`));
    assert.match(campos, new RegExp(`id="${id}"`));
    assert.match(storeRequest, new RegExp(`'${id}'`));
    assert.match(updateRequest, new RegExp(`'${id}'`));
  }
  assert.match(campos, /@selected\(\(string\) old\('montadora_id'/);
  assert.match(campos, /old\('nome', \$veiculoAtual\?->nome\)/);
  assert.match(campos, /@error\('montadora_id'\)/);
  assert.match(campos, /@error\('nome'\)/);
  assert.match(campos, /maxlength="255" required/);
  assert.match(backend, /Veiculo::create\(\$request->validated\(\)\)/);
  assert.match(backend, /\$veiculo->update\(\$request->validated\(\)\)/);
});
test('G16: CSS e imports isolados; proxima frente Montadora',()=>{
  assert.match(css, /\.cadastro\.feux-veiculos-g16\s*\{/);
  assert.match(css, /feux-veiculos-g16__card/);
  assert.match(css, /@media \(max-width:767\.98px\)/);
  assert.match(app, /_feux_veiculos_g16\.scss/);
  assert.match(app, /_feux_devolucoes_g15\.scss/);
  assert.doesNotMatch(css, /^\s*(?:html|body|table|form|button)\s*\{/m);
});
