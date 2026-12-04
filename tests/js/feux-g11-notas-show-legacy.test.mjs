import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync as read } from 'node:fs';
const api = read('app/Http/Controllers/NotasVueController.php','utf8');
const legacy = read('app/Http/Controllers/NotaController.php','utf8');
const show = read('resources/js/notas/vue/NotasApp.vue','utf8');
const item = read('resources/js/notas/vue/components/NotaItemDetalhe.vue','utf8');
const midia = read('resources/js/notas/vue/components/NotaProdutoMidia.vue','utf8');
const css = read('resources/css/notas/vue.css','utf8');

test('G11: dados legados confirmados no Show e no contrato Vue',()=>{
  for(const field of ['codigo','codigo_fabricante','codigo_barras','marca','imagem_url','estoque_minimo']) {
    assert.match(legacy,new RegExp("'"+field+"'\\s*=>"));
    assert.match(api,new RegExp("'"+field+"'\\s*=>"));
  }
  assert.match(api,/morphWith\(\[Produto::class/);
  assert.match(api,/marcaRelacionada/);
  assert.match(api,/imagens/);
});
test('G11: imagem, marca, codigos e estoque aparecem no componente',()=>{
  for(const field of ['item.marca','item.codigo','item.codigo_fabricante','item.codigo_barras','item.imagem_url','item.estoque_minimo','item.estoque_atual','item.garantia_dias'])
    assert.ok(item.includes(field),field);
  assert.match(midia,/@error="falhaImagem=true"/);
});
test('G11: acoes do show estao no topo sem perder operacoes oficiais',()=>{
  assert.ok(show.indexOf('class="sos-note-actions"') < show.indexOf('<h3>Itens da Nota'));
  assert.equal((show.match(/class="sos-note-actions"/g)||[]).length,1);
  for(const act of ['editNote','openFinalizar','cancelNote','deleteNote','urlDuplicar','pdf_download','pdf_interno','show_legado'])
    assert.ok(show.includes(act),act);
  assert.match(show,/<NotaItemDetalhe v-for="i in detalhes\.itens\.slice\(0,\s*showItemLimit\)"/);
  assert.match(show,/showItemLimit\.value\s*=\s*Math\.min\(total,\s*showItemLimit\.value\s*\+\s*8\)/);
  assert.ok(show.indexOf('class="sos-finalize"') < show.indexOf('<h3>Itens da Nota'));
});
test('G11: modal usa um unico scroll e toolbar sticky sem tocar outros modulos',()=>{
  assert.match(css,/FEUX_G11_NOTAS_SHOW/);
  assert.match(css,/\.sos-vue-notas-shell \.sos-modal\[open\]/);
  assert.match(css,/\.sos-vue-notas-shell \.sos-modal__body/);
  assert.match(css,/\.sos-note-actions \{ position:sticky/);
  assert.doesNotMatch(css,/^dialog\s*\{/m);
});
test('G11: legado de anexos e regras Laravel permanecem',()=>{
  assert.match(show,/NotaAnexoForm/);
  assert.match(show,/Abrir atendimento completo/);
  assert.match(api,/\$data\['pode_finalizar'\]/);
  assert.match(api,/\$data\['pode_cancelar'\]/);
});
