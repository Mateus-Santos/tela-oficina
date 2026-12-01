import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

const legacy = readFileSync('resources/scss/_feux_contraste_claro.scss', 'utf8');
const vue = readFileSync('resources/css/notas/vue.css', 'utf8');
const fonte = readFileSync('resources/scss/_colors.scss', 'utf8');
const notaLegada = readFileSync('resources/views/notas_item/cadastro_notas_itens.blade.php', 'utf8');
const notaVue = readFileSync('resources/js/notas/vue/components/NotaForm.vue', 'utf8');
const marcador = 'FEUX_NOTAS_CONTRASTE_CLARO_G07_20261128';

function luminancia(hex) {
  const [r,g,b] = hex.match(/[\da-f]{2}/gi).map(n => parseInt(n,16)/255)
    .map(n => n <= 0.04045 ? n/12.92 : ((n+0.055)/1.055)**2.4);
  return 0.2126*r + 0.7152*g + 0.0722*b;
}
function contraste(fg, bg) {
  const a=luminancia(fg), b=luminancia(bg);
  return (Math.max(a,b)+0.05)/(Math.min(a,b)+0.05);
}

test('Regressao: origem amarela global identificada; a cor e ilegivel no branco', () => {
  assert.match(fonte, /\$amarelo:\s*#f9fd00/);
  assert.ok(contraste('#f9fd00', '#ffffff') < 2);
});
test('Legado: nova Nota utiliza cor escura apenas nos rotulos de campos claros', () => {
  assert.match(notaLegada, /feux-notas-formulario feux-workspace-redesign feux-moderno/);
  assert.match(legacy, /FEUX_NOTAS_CONTRASTE_CLARO_G07_20261128/);
  assert.match(legacy, /:is\(\.feux-nota-seletores, #form-os-itens\) \.form-label/);
  assert.match(legacy, /color: #243449 !important/);
  assert.ok(contraste('#243449', '#ffffff') >= 7);
});
test('Vue: atalhos de cadastro em modal branco ganham link e foco legiveis', () => {
  assert.match(notaVue, /class="sos-quick-creates"/);
  assert.match(vue, /\.sos-vue-notas-shell \.sos-quick-creates a:visited/);
  // O CSS L03K exige tokens semanticos. Manter o valor azul G07 e o escopo.
  assert.match(vue, /--sos-text-link:\s*#1855ad;/);
  assert.match(vue, /--sos-text-link-hover:\s*#113d7f;/);
  assert.match(vue, /\.sos-vue-notas-shell \.sos-quick-creates a:visited\s*\{[^}]*color:\s*var\(--sos-text-link\)\s*!important/s);
  assert.match(vue, /\.sos-vue-notas-shell \.sos-quick-creates a:hover\s*\{[^}]*color:\s*var\(--sos-text-link-hover\)\s*!important/s);
  assert.match(vue, /:focus-visible/);
  assert.ok(contraste('#1855ad', '#ffffff') >= 7);
});
test('Estilos permanecem confinados as duas superficies de Notas', () => {
  for (const css of [legacy, vue]) {
    const bloco=css.slice(css.indexOf('/* '+marcador));
    assert.ok(bloco.length>100);
    assert.doesNotMatch(bloco, /(?:^|\n)\s*(?:body|a|label|button|\*|\.cadastro)\s*\{/);
  }
  assert.match(legacy, /\.cadastro\.feux-moderno\s*\n:is\(\.bg-dark/);
});
