import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { join } from 'node:path';
const file = p => readFileSync(join(process.cwd(), p), 'utf8');
const views = [
  'produto/listarproduto_unificado.blade.php',
  'produto/cadastroproduto.blade.php',
  'produto/editarproduto.blade.php',
  'produto/showproduto.blade.php',
  'estoque/index.blade.php',
  'estoque/movimentacoes.blade.php',
  'estoque/ajuste.blade.php',
  'estoque/saida.blade.php',
];
const path = name => `resources/views/${name}`;
test('P03C: oito telas adotam design system sem substituir a operação Blade/Livewire', () => {
  assert.doesNotMatch(file(path('produto/listarproduto.blade.php')), /sos-ds-p03c/, 'listagem legada fora do escopo');
  for (const v of views) {
    const data = file(path(v));
    assert.match(data, /sos-ds-page sos-ds-p03c/, v);
    assert.match(data, /sos-ds-panel|sos-ds-product-hero__frame/, v);
  }
});
test('P03C: filtros e paginação continuam nos endpoints atuais', () => {
  for (const v of ['produto/listarproduto_unificado.blade.php','estoque/index.blade.php','estoque/movimentacoes.blade.php']) {
    const data = file(path(v));
    assert.match(data, /<x-filtros-container\b/, v);
    assert.match(data, /->links\(\)/, v);
    assert.match(data, /sos-ds-panel--results/, v);
  }
});
test('P03C: cadastro e edição preservam POST, PUT, CSRF e Livewire', () => {
  const create=file(path('produto/cadastroproduto.blade.php'));
  const edit=file(path('produto/editarproduto.blade.php'));
  assert.match(create, /route\('produtos\.store'\)/);
  assert.match(edit, /route\('produtos\.update', \$produto->id\)/);
  for(const s of [create,edit]){
    assert.match(s, /@csrf/);
    assert.match(s, /<livewire:produto\.form-produto/);
    assert.match(s, /method="POST"/);
  }
  assert.match(edit, /@method\('PUT'\)/);
});
test('P03C: ajustes e saídas preservam formulários de negócio', () => {
  const ajuste=file(path('estoque/ajuste.blade.php'));
  const saida=file(path('estoque/saida.blade.php'));
  assert.match(ajuste, /estoque\.registrarAjuste/);
  assert.match(ajuste, /name="novo_saldo"/);
  assert.match(saida, /estoque\.registrarSaida/);
  assert.match(saida, /name="quantidade"/);
  for (const s of [ajuste,saida]) assert.match(s, /@csrf/);
});
test('P03C: estilos são opt-in, sem regras para Compras', () => {
  const scss=file('resources/scss/_feux_design_system_p03c.scss');
  const base=file('resources/scss/_feux_ui_base_p00.scss');
  assert.match(base, /@use '\.\/_feux_design_system_p03c\.scss';/);
  assert.match(scss, /\.cadastro\.feux-moderno\.sos-ds-page\.sos-ds-p03c/);
  assert.doesNotMatch(scss, /\[data-feux-(?:compras|compra)/);
});
