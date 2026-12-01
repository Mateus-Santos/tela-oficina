import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { execFileSync } from 'node:child_process';
const f = p => readFileSync(p, 'utf8');
const old = p => execFileSync('git', ['show', `HEAD:${p}`], { encoding: 'utf8' });
const scss = f('resources/scss/_feux_ui_base_p00.scss');
const app = f('resources/scss/_app.scss');
const filt = f('resources/scss/_filtros.scss');
const contrast = f('resources/scss/_feux_contraste_claro.scss');
const views = [
  'resources/views/contas_pagar/index.blade.php',
  'resources/views/contas_pagar/create.blade.php',
  'resources/views/contas_pagar/edit.blade.php',
  'resources/views/financeiro/contas_receber/index.blade.php',
  'resources/views/estoque/index.blade.php',
  'resources/views/notas_item/listar_notas_itens.blade.php'
];
const lum = hex => {
  const vals = (hex.match(/[0-9a-f]{2}/ig) ?? []).map(x => parseInt(x,16)/255)
    .map(v => v<=0.04045?v/12.92:((v+0.055)/1.055)**2.4);
  assert.equal(vals.length,3);
  return .2126*vals[0]+.7152*vals[1]+.0722*vals[2];
};
const ratio = (a,b)=> (Math.max(lum(a),lum(b))+.05)/(Math.min(lum(a),lum(b))+.05);

test('P00A demonstra defeito: amarelo anterior reprova AA sobre fundo claro', () => {
  assert.match(filt, /\.form-label, h2, h3, h4, h5, h6\s*\{\s*color:\s*\$color_4\s*!important/);
  assert.ok(ratio('#f9fd00','#eaeaea')<4.5);
  assert.equal(filt,old('resources/scss/_filtros.scss'));
});

test('P00A texto principal e auxiliar aprovam contraste AA em branco e cinza claro', () => {
  for (const pair of [['#243449','#ffffff'],['#243449','#eaeaea'],
                       ['#526170','#ffffff'],['#526170','#eaeaea'],
                       ['#1b293b','#ffffff'],['#1855ad','#ffffff']]) {
    assert.ok(ratio(...pair)>=4.5,`${pair.join(' / ')}: ${ratio(...pair).toFixed(2)}`);
  }
});

test('P00A corrige rotulos apenas dentro de .cadastro .filtros-container', () => {
  assert.match(scss,/\.cadastro \.filtros-container\s*\{/);
  assert.match(scss,/:is\(\.form-label, \.filtros-container__label\)\s*\{/);
  assert.match(scss,/color: var\(--sos-ui-text\) !important/);
  assert.match(scss,/background-color: transparent !important/);
  assert.match(scss,/background-image: none !important/);
  assert.match(scss,/font-size: 1rem/);
  assert.match(scss,/font-weight: 600/);
  assert.doesNotMatch(scss,/\$amarelo|#f9fd00/);
  assert.doesNotMatch(scss,/(^|\n)\s*(?:\.form-label|label|h[1-6]|input|select|body|\.cadastro)\s*\{/);
});

test('P00A design tokens reutilizaveis sem alterar fontes globais', () => {
  for (const key of ['--sos-ui-font-body','--sos-ui-font-heading','--sos-ui-text',
                     '--sos-ui-muted','--sos-ui-focus']) assert.ok(scss.includes(key));
  assert.equal(f('resources/views/layouts/layout.blade.php'),old('resources/views/layouts/layout.blade.php'));
  assert.equal(f('resources/scss/_colors.scss'),old('resources/scss/_colors.scss'));
  assert.equal(f('resources/scss/_style_cad.scss'),old('resources/scss/_style_cad.scss'));
});

test('P00A preserva filtros GET, rotas, campos e operacoes originais', () => {
  for (const p of views) assert.equal(f(p),old(p),p);
  for (const p of ['resources/views/components/filtros-container.blade.php',
                   'app/Http/Controllers/ContaPagarController.php',
                   'resources/js/notas/vue/main.js']) assert.equal(f(p),old(p),p);
  // O P02F substitui exclusivamente sete cores literais por tokens semanticos.
  // O teste P02F verifica o CSS inteiro contra a transformacao exata do P02E.
  const notasCss = f('resources/css/notas/vue.css');
  assert.match(notasCss, /\.sos-vue-notas-shell\s*\{/);
  assert.match(notasCss, /--sos-text-link-hover:\s*#113d7f/);
  assert.match(notasCss, /--sos-text-media-muted:\s*#617894/);
});

test('P00A novo estilo e importados ao final sem reordenar CSS preexistente', () => {
  const name="@use './_feux_ui_base_p00.scss';";
  assert.equal(app.trim().split('\n').at(-1),name);
  assert.equal(app.split(name).length-1,1);
  // HEAD e P00A: a importacao ja deve existir exatamente uma vez.
  assert.equal(app.trimEnd(),old('resources/scss/_app.scss').trimEnd());
  // O ancestral HEAD^ e G29, sem o import novo; impede reordenacao legada.
  const parent = execFileSync('git', ['show', 'ef08a2968a0ad57488cbc9002b9ddb35b08ffa23:resources/scss/_app.scss'], { encoding: 'utf8' });
  assert.equal(app.replace(`\n${name}`,'').trimEnd(),parent.trimEnd());
  assert.equal(contrast,old('resources/scss/_feux_contraste_claro.scss'));
});

test('P00A preserva a Central de Notas Vue e seus testes de paridade', () => {
  for (const p of ['resources/js/notas/vue/NotasApp.vue',
                   'resources/js/notas/vue/components/NotaForm.vue',
                   'resources/views/notas_item/vue/index.blade.php',
                   'config/feux_notas.php']) assert.equal(f(p),old(p),p);
});

test('P00A documenta QA real, integracao pendente e migracao Vue posterior', () => {
  const doc=f('docs/FEUX_VUE_P00A_CONTRASTE_FILTROS.md');
  for (const pat of [/G29/, /contraste/i, /QA real/i, /Vue 3/, /sem escrita no banco/i,
                    /development/i, /sem deploy/i]) assert.match(doc,pat);
});
