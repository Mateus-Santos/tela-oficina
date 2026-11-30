import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
const get = path => readFileSync(path, 'utf8');
const files = [
  'resources/views/compra/index.blade.php',
  'resources/views/compra/show.blade.php',
  'resources/views/compra/devolucoes/create.blade.php',
  'resources/views/compra/devolucoes/documental.blade.php',
];
const css = get('resources/scss/_feux_compras_visual_g10.scss');

test('G10: todas as quatro superficies possuem a mesma ancora CSS exclusiva',()=>{
  for (const f of files) {
    const s=get(f);
    assert.equal((s.match(/feux-compras-visual-g10/g)||[]).length,1, f);
    assert.match(s,/class="container cadastro[^\"]*feux-compras-visual-g10"/);
  }
});
test('G10: listagem preserva filtros e cards mobile / tabela desktop',()=>{
  const s=get(files[0]);
  assert.match(s,/x-list-header/);
  assert.match(s,/feux-compras-v2__atalho/);
  assert.match(s,/feux-compra-mobile__item/);
  assert.match(s,/table-responsive/);
  assert.match(s,/route\('compras\.index'/);
});
test('G10: detalhes preservam secoes e resumo de devolucoes',()=>{
  const s=get(files[1]);
  assert.match(s,/feux-compra-situacao/);
  assert.match(s,/devolucoes-compra-titulo/);
  assert.match(s,/@include\('compra\.devolucoes\.resumo'\)/);
});
test('G10: devolucoes preservam endpoints, UUID, CSRF, confirmacoes e scripts',()=>{
  const op=get(files[2]),doc=get(files[3]);
  assert.match(op,/route\('compras\.devolucoes\.store'/);
  assert.match(doc,/route\('compras\.devolucoes\.documental\.store'/);
  for (const s of [op,doc]) {
    assert.match(s,/@csrf/);
    assert.match(s,/operacao_uuid/);
    assert.match(s,/confirmacao_fisica/);
    assert.match(s,/@vite/);
  }
  assert.match(doc,/confirmacao_financeira/);
  assert.match(op,/data-feux-submit-operacional/);
  assert.match(doc,/data-feux-submit-devolucao/);
});
test('G10: estilos so alcancam Compras com classe explicita e sao importados',()=>{
  assert.match(css,/\.cadastro\.feux-compras-visual-g10\s*\{/);
  assert.doesNotMatch(css,/(^|\n)(body|html|\.cadastro|\.card|button)\s*\{/);
  assert.match(get('resources/scss/_app.scss'),/_feux_compras_visual_g10\.scss/);
});
test('G10: estados de foco, mobile, invalidos e movimento reduzido',()=>{
  assert.match(css,/:focus-visible/);
  assert.match(css,/aria-invalid/);
  assert.match(css,/max-width:\s*767\.98px/);
  assert.match(css,/max-width:\s*575\.98px/);
  assert.match(css,/prefers-reduced-motion/);
  assert.match(css,/data-feux-devolucao-item/);
  assert.match(css,/feux-compra-mobile__item/);
});
