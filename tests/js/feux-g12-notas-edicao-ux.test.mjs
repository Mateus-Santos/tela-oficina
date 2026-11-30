import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
const read = path => readFileSync(path, 'utf8');
const form = read('resources/js/notas/vue/components/NotaForm.vue');
const show = read('resources/js/notas/vue/components/NotaItemDetalhe.vue');
const media = read('resources/js/notas/vue/components/NotaProdutoMidia.vue');
const css = read('resources/css/notas/vue.css');

test('G12: salvar e fechar no TOPO, submetimento Vue mantido e sem rodape duplicado',()=>{
 assert.match(form, /@submit.prevent="enviar"/);
 assert.match(form, /class="sos-note-form-toolbar"/);
 assert.ok(form.indexOf('class="sos-note-form-toolbar"') < form.indexOf('<h3>Atendimento</h3>'));
 assert.equal((form.match(/type="submit" class="sos-btn sos-btn--primary"/g)||[]).length,1);
 assert.equal((form.match(/Fechar sem salvar/g)||[]).length,1);
 assert.match(form, /:disabled="loading \|\| !form.itens.length"/);
 assert.match(form, /emit\('salvar', payload\)/);
});
test('G12: total e quantidade sempre visiveis na edicao',()=>{
 assert.match(form, /Total previsto: \{\{ money\(total\) \}\}/);
 assert.match(form, /form.itens.length/);
 assert.match(css, /\.sos-note-form-toolbar \{ position:sticky/);
});
test('G12: Show e formulario reutilizam midia com fallback de imagem',()=>{
 assert.match(show, /import NotaProdutoMidia/);
 assert.match(show, /<NotaProdutoMidia/);
 assert.match(form, /import NotaProdutoMidia/);
 assert.match(form, /<NotaProdutoMidia/);
 assert.match(media, /@error="falhaImagem=true"/);
 assert.match(media, /bi-tools/);
});
test('G12: dados de produto da Nota existente e da nova busca sao visiveis na edicao',()=>{
 assert.match(form, /item\._produto \|\| item/);
 for(const name of ['imagem_url','marca','codigo','codigo_fabricante','codigo_barras','estoque_atual','estoque_minimo'])
   assert.ok(form.includes(name),name);
 assert.match(form, /i\.itemable_type === PRODUTO/);
 assert.match(form, /:disabled="loading \|\| \(i.id && i.itemable_type === OS\)"/);
});
test('G12: CSS confinado ao modulo e responsivo',()=>{
 assert.match(css, /FEUX_G12_NOTAS_EDICAO_UX/);
 assert.match(css, /\.sos-vue-notas-shell \.sos-note-form-toolbar/);
 assert.match(css, /@media\(max-width:650px\)/);
 assert.doesNotMatch(media, /fetch\(|axios|\.post\(/);
});
