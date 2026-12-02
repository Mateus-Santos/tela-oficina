import test from 'node:test';
import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
import {resumoFinanceiroNota, percentualAplicado} from '../../resources/js/notas/vue/resumoFinanceiroNota.mjs';
import {distribuirDescontoCategoria, PRODUTO, OS} from '../../resources/js/notas/vue/descontoGeralNota.mjs';
const read = path => readFileSync(path,'utf8');
const form=read('resources/js/notas/vue/components/NotaForm.vue');
const app=read('resources/js/notas/vue/NotasApp.vue');
const css=read('resources/css/notas/vue.css');
const item=(tipo,preco,desconto,id)=>({itemable_type:tipo,quantidade:1,valor_unitario:preco,desconto,itemable_id:id});

test('P05: resumo separado por pecas e servicos, com percentuais e total exatos',()=>{
    const r=resumoFinanceiroNota([item(PRODUTO,500,30,1),item(PRODUTO,350,20,2),item(OS,200,20,3)]);
    assert.deepEqual(r.pecas,{bruto:850,desconto:50,liquido:800,percentual:5.88,quantidade:2});
    assert.deepEqual(r.servicos,{bruto:200,desconto:20,liquido:180,percentual:10,quantidade:1});
    assert.deepEqual(r.total,{bruto:1050,desconto:70,liquido:980,percentual:6.67,quantidade:3});
});

test('P05: desconto em categorias vazias e centavos nao gera NaN',()=>{
    const r=resumoFinanceiroNota([item(PRODUTO,.01,.01,1)]);
    assert.equal(r.total.percentual,100);
    assert.equal(r.total.liquido,0);
    assert.equal(r.servicos.percentual,0);
    assert.equal(percentualAplicado(0,0),0);
    assert.equal(percentualAplicado(850,50),5.88);
});

test('P05: recuperar desconto de categoria e reaplicar em valor nao desloca centavos',()=>{
    const itens=[item(PRODUTO,500,30,1),item(PRODUTO,350,20,2),item(OS,200,20,3)];
    const b=distribuirDescontoCategoria(itens,'produto','valor',50);
    assert.equal(resumoFinanceiroNota(b).total.desconto,70);
    assert.equal(resumoFinanceiroNota(itens).total.desconto,70);
});

test('P05: popup usa dialog nativo e campos de reais e percentual preenchidos',()=>{
    for(const token of ['ref="descontoDialog"','showModal()','descontoPercentual.value = percentualAplicado','descontoValor.value = Number(atual.descontos.toFixed(2))','@cancel.prevent="fecharDescontoGeral"','@input="editarDescontoValor"','@input="editarDescontoPercentual"','Aplicar desconto na categoria'])
      assert.ok(form.includes(token),token);
    assert.ok(form.indexOf('    </form>') < form.indexOf('ref="descontoDialog"'),'o dialogo deve ficar fora do formulario principal');
    assert.ok(form.includes('aria-label="Demonstrativo de peças, serviços e descontos"'));
});

test('P05: detalhamento e CSS restritos a Central de Notas',()=>{
    for (const token of ['discriminacaoNota.pecas.bruto','discriminacaoNota.servicos.desconto','discriminacaoNota.total.percentual','Total oficial salvo'])
      assert.ok(app.includes(token),token);
    for (const token of ['SOS_NOTAS_P05_MODAL_DESCONTO_DETALHAMENTO','.sos-vue-notas-shell .sos-discount-dialog','.sos-vue-notas-shell .sos-notas-breakdown','content-visibility:auto','backdrop-filter:none'])
      assert.ok(css.includes(token),token);
    assert.ok(!css.split('SOS_NOTAS_P05_MODAL_DESCONTO_DETALHAMENTO')[1].includes('body{'));
});
