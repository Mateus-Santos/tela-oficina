import test from 'node:test';
import assert from 'node:assert/strict';
import {fonteAntesP05} from './helpers/sos-notas-p05-historico.mjs';
import {semEstiloVisualRelease} from './helpers/sos-release-layout-historico.mjs';
import { readFileSync } from 'node:fs';
import { createHash } from 'node:crypto';
import { execFileSync } from 'node:child_process';
const f = p => readFileSync(p, 'utf8');
// Baselines imutaveis: G29 anterior ao P00A + CSS Notas do PR167.
const hashes = Object.freeze({
  "app/Http/Controllers/ContaPagarController.php": "2d1e2a2e43884e756fb437b4d88ad91a7760990151064f5b340494ad68daa626",
  "config/feux_notas.php": "d22ecd8221eb7b4c50e518dcbe843eb7f6864fd0cf10534ae0492add5ab3af5a",
  "resources/js/notas/vue/NotasApp.vue": "5ccdc8218ab9cf0cb72f556cbe8c404b46e4256562e719093aed057817e71727",
  "resources/js/notas/vue/components/NotaForm.vue": "d8f5138f1e42c630a59ac795f1cb6466291bc28091b37f9eb5a36552cea60ae5",
  "resources/js/notas/vue/main.js": "1eeb895ea5b2e61124ca4681bb74caf8a1ceea84a0e5bf33a0ce3d05366dd6f7",
  "resources/scss/_app.scss": "108959229d418c9324011c7c23ec8fc3faffa54712eca3c9286b0a2da92e0c64",
  "resources/scss/_colors.scss": "9fba544bd10798eceb1e7f16ffb35d8f38421401d5943877106645dba6ea75f6",
  "resources/scss/_feux_contraste_claro.scss": "ad3e6b458ce08f807345feba86b572d0e5a7dc49eded192ad3cf9d31fc71305a",
  "resources/scss/_filtros.scss": "719ddc2c56d225e3ddd7bbdb93d3e93e9e9b34581986908f3323ecbccd813920",
  "resources/scss/_style_cad.scss": "bba930172aff171da16f339b7fa03c79c0668bd5ab82d51811e5986b58359d59",
  "resources/views/components/filtros-container.blade.php": "92e491d90fdd8cea88fc8dd87c7d55267573605ca38fa9750dbcc7f53b817ce0",
  "resources/views/contas_pagar/create.blade.php": "c67f7afd4b044fe17fb3f4a3b2883bb28ade42db183ec4f3152538b96e7b8bfe",
  "resources/views/contas_pagar/edit.blade.php": "65085a6ed59b9c52f1f771aa52cc5b568b947d83f333958349b65b849010633d",
  "resources/views/contas_pagar/index.blade.php": "3a4395453f54edb834f37697cd6a363b345bf0d43e78d264f03d0a1750320247",
  "resources/views/estoque/index.blade.php": "126e35d47645efae1e012e9368f36a3dd953e4bb0f697c458715339c6a160cd3",
  "resources/views/financeiro/contas_receber/index.blade.php": "6274b97ae2034454c4df24088bf87eec35a6d418c7b2d1f143449eb982a62d09",
  "resources/views/layouts/layout.blade.php": "0fc1d17345fd8337154c5baa2e0fa467b1418534e5417615fd923cd1f7195a4d",
  "resources/views/notas_item/listar_notas_itens.blade.php": "a7373f93c86a744935a4b7931fbd197b42bcb27a83c63e375d3f1798638029d3",
  "resources/views/notas_item/vue/index.blade.php": "2d1e4c8cc2d48cb3d780b951c377c0730f8d70c5404a409cb15bbfb0288af080"
});
const sha256 = text => createHash('sha256').update(text).digest('hex');
const expectUntouched = (p, content = f(p)) => {
  content = fonteAntesP05(p, semEstiloVisualRelease(p, content));
  assert.ok(Object.hasOwn(hashes, p), `baseline ausente: ${p}`);
  assert.equal(sha256(p === 'resources/scss/_app.scss' ? content.trimEnd() : content), hashes[p], p);
};
const scss = f('resources/scss/_feux_ui_base_p00.scss');
const app = f('resources/scss/_app.scss');
const filt = f('resources/scss/_filtros.scss');
const contrast = f('resources/scss/_feux_contraste_claro.scss');
const views = [
  'resources/views/contas_pagar/index.blade.php',
  'resources/views/contas_pagar/create.blade.php',
  'resources/views/contas_pagar/edit.blade.php',
  'resources/views/financeiro/contas_receber/index.blade.php',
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
  expectUntouched('resources/scss/_filtros.scss', filt);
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
  expectUntouched('resources/views/layouts/layout.blade.php');
  expectUntouched('resources/scss/_colors.scss');
  expectUntouched('resources/scss/_style_cad.scss');
});

test('P00A/P03D preservam filtros, rotas, campos e operacoes financeiras', () => {
  for (const path of views) {
    if (path.startsWith('resources/views/notas_item/')) {
      expectUntouched(path);
      continue;
    }
    // Visual P03D comparado ao HEAD P04: nenhuma operação financeira nova.
    const current = f(path);
    const previous = execFileSync('git', ['show', `HEAD:${path}`], {encoding:'utf8'});
    const routes = text => [...text.matchAll(/route\(\s*'([^']+)'/g)].map(m => m[1]).sort();
    const fields = text => [...text.matchAll(/\bname="([^"]+)"/g)].map(m => m[1]).sort();
    assert.deepEqual(routes(current), routes(previous), path);
    assert.deepEqual(fields(current), fields(previous), path);
    for (const marker of ['<form', '@csrf', '@method(', '<x-filtros-container', '</x-filtros-container>']) {
      assert.equal(current.split(marker).length, previous.split(marker).length, `${path}: ${marker}`);
    }
    assert.match(current, /sos-ds-p03d/, path);
  }
  for (const p of ['resources/views/components/filtros-container.blade.php',
                   'app/Http/Controllers/ContaPagarController.php',
                   'resources/js/notas/vue/main.js']) expectUntouched(p);
  // CSS de Notas tem transformacao P02F integralmente auditada no teste P02F.
  // O token de midia chama-se --sos-text-media-muted na feature;
  // --sos-text-media-placeholder na development tinha mesmo valor e seletor.
  const notasCss = f('resources/css/notas/vue.css');
  assert.match(notasCss, /\.sos-vue-notas-shell\s*\{/);
  assert.match(notasCss, /--sos-text-link-hover:\s*#113d7f;/);
  assert.match(notasCss, /--sos-text-media-muted:\s*#617894;/);
  assert.match(notasCss, /\.sos-note-product__media\s*\{[^}]*color:var\(--sos-text-media-muted\)/);
});

// P03C altera somente os painéis visuais de Estoque; o contrato antigo segue idêntico.
test('P00A/P03C: estoque preserva filtros, campos, rotas e ações originais', () => {
  const path='resources/views/estoque/index.blade.php';
  const current=f(path);
  const baseline=execFileSync('git',['show',`HEAD:${path}`],{encoding:'utf8'});
  const routes = s => [...s.matchAll(/route\(\s*'([^']+)'/g)].map(x=>x[1]).sort();
  const fields = s => [...s.matchAll(/\bname="([^"]+)"/g)].map(x=>x[1]).sort();
  assert.deepEqual(routes(current),routes(baseline));
  assert.deepEqual(fields(current),fields(baseline));
  for(const value of ['<form','@csrf','@method(','<x-filtros-container','</x-filtros-container>'])
    assert.equal(current.split(value).length,baseline.split(value).length,value);
  for(const value of ['$totalProdutos','$produtosEstoqueNormal','$produtosBaixoEstoque','$produtosZerados'])
    assert.ok(current.includes(value), value);
  assert.match(current,/sos-ds-page sos-ds-p03c/);
});

test('P00A novo estilo e importados ao final sem reordenar CSS preexistente', () => {
  const name="@use './_feux_ui_base_p00.scss';";
  assert.equal(app.trim().split('\n').at(-1),name);
  assert.equal(app.split(name).length-1,1);
  expectUntouched('resources/scss/_app.scss', app.replace(`\n${name}`,'').trimEnd());
  expectUntouched('resources/scss/_feux_contraste_claro.scss', contrast);
});

test('P00A preserva a Central de Notas Vue e seus testes de paridade', () => {
  for (const p of ['resources/js/notas/vue/NotasApp.vue',
                   'resources/js/notas/vue/components/NotaForm.vue',
                   'resources/views/notas_item/vue/index.blade.php',
                   'config/feux_notas.php']) expectUntouched(p);
});

test('P00A documenta QA real, integracao pendente e migracao Vue posterior', () => {
  const doc=f('docs/FEUX_VUE_P00A_CONTRASTE_FILTROS.md');
  for (const pat of [/G29/, /contraste/i, /QA real/i, /Vue 3/, /sem escrita no banco/i,
                    /development/i, /sem deploy/i]) assert.match(doc,pat);
});
