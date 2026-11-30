import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
const read = p => readFileSync(p, 'utf8');
const forms = [
  ['resources/views/compra/devolucoes/create.blade.php', 'operacional'],
  ['resources/views/compra/devolucoes/documental.blade.php', 'documental'],
];
for (const [path, kind] of forms) {
  test(`G15 ${kind}: navegacao por etapas sem duplicar submissao`, () => {
    const s = read(path);
    assert.equal((s.match(/aria-label="Etapas da devolução"/g) || []).length, 1);
    for (const id of ['g15-devolucao-documento', 'g15-devolucao-itens', 'g15-devolucao-confirmar']) {
      assert.equal((s.match(new RegExp(`id="${id}"`, 'g')) || []).length, 1, id);
      assert.equal((s.match(new RegExp(`href="#${id}"`, 'g')) || []).length, 1, id);
    }
    assert.match(s, /operacao_uuid/);
    assert.match(s, /@csrf/);
    assert.equal((s.match(/method="POST"/g) || []).length, 1);
    assert.equal((s.match(/type="submit"/g) || []).length, 1);
    assert.match(s, /feux-compras-visual-g10/);
  });
}
test('G15 operacional preserva operacao de estoque e salvaguardas fisicas', () => {
  const s = read(forms[0][0]);
  for (const token of ['data-feux-devolucao-operacional', 'data-feux-quantidade-operacional',
    'data-feux-submit-operacional', 'confirmacao_fisica', 'compras.devolucoes.store']) {
    assert.ok(s.includes(token), token);
  }
  assert.match(s, /não emite NF-e/);
});
test('G15 documental preserva escolha recusado\/estoque e conciliacao financeira', () => {
  const s = read(forms[1][0]);
  for (const token of ['data-feux-devolucao-documental', 'data-feux-modalidade',
    'data-feux-quantidade', 'data-feux-submit-devolucao', 'confirmacao_fisica',
    'confirmacao_financeira', 'compras.devolucoes.documental.store']) {
    assert.ok(s.includes(token), token);
  }
  assert.match(s, /não é emissão de NF-e/);
});
test('G15 importa CSS isolado, sem alterar estilos globais ou Actions Laravel', () => {
  const css = read('resources/scss/_feux_devolucoes_g15.scss');
  const app = read('resources/scss/_app.scss');
  assert.match(css, /\.cadastro\.feux-compras-visual-g10\s*\{/);
  assert.match(css, /\.feux-g15-devolucoes__etapas\s*\{/);
  assert.match(css, /scroll-margin-top/);
  assert.match(app, /_feux_devolucoes_g15\.scss/);
  assert.match(app, /_feux_compras_fluxo_g14\.scss/);
  assert.doesNotMatch(css, /^\s*(?:html|body|table|button)\s*\{/m);
});
