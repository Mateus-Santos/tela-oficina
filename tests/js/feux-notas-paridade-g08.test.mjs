import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { distribuirDescontoCategoria, resumoCategoria, PRODUTO, OS } from '../../resources/js/notas/vue/descontoGeralNota.mjs';
import { urlDuplicacaoNota } from '../../resources/js/notas/vue/urlDuplicacaoNota.mjs';
const form=readFileSync('resources/js/notas/vue/components/NotaForm.vue','utf8');
const app=readFileSync('resources/js/notas/vue/NotasApp.vue','utf8');
const item=readFileSync('resources/js/notas/vue/components/NotaItemDetalhe.vue','utf8');
const css=readFileSync('resources/css/notas/vue.css','utf8');
const routes=readFileSync('routes/web.php','utf8');
const i=(valor_unitario,tipo=PRODUTO,id=1) => ({itemable_type:tipo,itemable_id:id,quantidade:1,valor_unitario,desconto:0,_key:String(id)});

test('R$ 50 em R$ 850 permanecem R$ 50 exatos apos distribuicao por centavos', () => {
  const src=[i(500),i(350,PRODUTO,2),i(100,OS,3)];
  const r=distribuirDescontoCategoria(src,'produto','valor',50);
  assert.equal(Math.round((r[0].desconto+r[1].desconto)*100),5000);
  assert.equal(r[2],src[2]);
  assert.equal(src[0].desconto,0);
  assert.equal(r[0]._key,'1');
});
test('Desconto percentual arredonda uma vez e nunca ultrapassa bruto',()=>{
  const r=distribuirDescontoCategoria([i(0.01),i(0.01,PRODUTO,2),i(0.01,PRODUTO,3)],'produto','percentual',33.33);
  assert.equal(r.reduce((s,x)=>s+x.desconto,0).toFixed(2),'0.01');
  assert.ok(r.every(x=>x.desconto<=x.valor_unitario));
});
test('Categorias separadas; desconto zero remove apenas desta categoria',()=>{
  const a=[i(60),i(80,OS,2)];
  const b=distribuirDescontoCategoria(a,'os','valor',10);
  const c=distribuirDescontoCategoria(b,'produto','valor',0);
  assert.equal(c[0].desconto,0);
  assert.equal(c[1].desconto,10);
  assert.deepEqual(resumoCategoria(c,'os'),{quantidade:1,bruto:80,descontos:10});
});
test('Valores invalidos bloqueados antes de enviar ao Laravel',()=>{
  for (const valor of [-1,Number.NaN,Number.POSITIVE_INFINITY]) {
    assert.throws(()=>distribuirDescontoCategoria([i(50)],'produto','valor',valor));
  }
  assert.throws(()=>distribuirDescontoCategoria([],'produto','valor',5));
  assert.throws(()=>distribuirDescontoCategoria([i(20)],'outra','valor',5));
});
test('Duplicacao so cria URL da rota oficial same-origin com id valido',()=>{
  assert.equal(urlDuplicacaoNota('/notas/42',42,'https://oficina.example'),'https://oficina.example/notas/42/duplicar');
  assert.equal(urlDuplicacaoNota('https://externo.example/notas/42',42,'https://oficina.example'),'');
  assert.equal(urlDuplicacaoNota('/notas/43',42,'https://oficina.example'),'');
  assert.match(routes,/notas\/\{nota\}\/duplicar/);
});
test('Central Vue preserva os contratos e atalhos de contingencia',()=>{
  assert.match(form,/distribuirDescontoCategoria/);
  assert.match(form,/Desconto geral/);
  assert.match(app,/Duplicar Nota \(fluxo oficial\)/);
  assert.match(app,/detalhes\.urls\.show_legado/);
  assert.match(app,/NotaAnexoForm/);
  assert.match(item,/item\.garantia_dias/);
  assert.match(app,/detalhes\.observacoes/);
  assert.match(css,/FEUX_G08_PARIDADE_DESCONTOS/);
});
