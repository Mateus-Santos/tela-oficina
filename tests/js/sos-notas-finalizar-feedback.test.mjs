import test from 'node:test';
import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
import {execFileSync} from 'node:child_process';
import vm from 'node:vm';
import {fonteAntesP05} from './helpers/sos-notas-p05-historico.mjs';
const path = 'resources/js/notas/vue/NotasApp.vue';
const source = readFileSync(path,'utf8');
const base = execFileSync('git',['show','2ece4a34714bafad79861dfb8bf99567409359c2:'+path],{encoding:'utf8'});
const start = source.indexOf('async function openFinalizar() {');
const end = source.indexOf('function handlePopstate() {',start);
assert.ok(start>=0 && end>start);
const functions = source.slice(source.indexOf('async function parseError(r) {'),source.indexOf('async function get(url, signal) {')) + source.slice(start,end);
function setup({existing=true, postError='', validationErrors=null, refreshError='', categoriesError=''}={}) {
    const ref = value=>({value});
    const detalhes=ref({id:120,pode_finalizar:true,total:30,conta_receber:existing?{id:1}:null});
    const finalizeOpen=ref(false), finalizeError=ref(''), pending=ref(''), categorias=ref([]), categoria=ref(''), parcelas=ref([]);
    const requests=[], messages=[];
    const context={detalhes,finalizeOpen,finalizeError,pending,categorias,categoria,parcelas,modalOpen:ref(true),props:{api:'/notas/painel/api'},
        notify:(msg,err)=>messages.push([msg,err]),
        mutate:async(...args)=>{requests.push(args);if(postError || validationErrors)throw await context.parse({status:422,json:async()=>validationErrors?{message:'Dados invalidos',errors:validationErrors}:{message:postError}});return {message:'Nota finalizada com sucesso.'}},
        get:async url=>{if(url.includes('opcoes?')){if(categoriesError)throw new Error(categoriesError);return {data:[{id:3}]}};if(refreshError)throw new Error(refreshError);return {data:{...detalhes.value,status:'Finalizado'}}},
        loadBoard:async()=>{}, Date, Number, String, Error};
    vm.createContext(context);vm.runInContext(functions+'\nglobalThis.open = openFinalizar; globalThis.finish = finishNote; globalThis.parse = parseError;',context);
    return {...context,requests,messages};
}
test('422 de estoque/financeiro aparece no modal e preserva estado e dados',async()=>{
    const e='Estoque insuficiente para o produto de teste.';
    const c=setup({postError:e});await c.open();await c.finish();
    assert.equal(c.finalizeError.value,e);assert.equal(c.finalizeOpen.value,true);assert.equal(c.pending.value,'');
    assert.equal(c.requests.length,1);assert.equal(JSON.stringify(c.requests[0]),JSON.stringify(['/notas/painel/api/120/finalizar','POST',{}]));
    assert.match(source,/v-if="finalizeError"[^>]*role="alert"/);assert.match(source,/\{\{ finalizeError \}\}/);
});
test('422 com errors do Laravel preserva mensagens de campos e parcelamento',async()=>{
    const c=setup({existing:false,validationErrors:{parcelas:['Soma das parcelas divergente.'],categoria_financeira_id:['Categoria invalida.']}});
    await c.open();await c.finish();assert.equal(c.finalizeError.value,'Soma das parcelas divergente. · Categoria invalida.');
    assert.equal(c.finalizeOpen.value,true);assert.equal(c.parcelas.value.length,1);
});
test('erro ao carregar categorias e exibido no painel e limpo ao reabrir',async()=>{
    const c=setup({existing:false,categoriesError:'Falha de categorias'});await c.open();assert.equal(c.finalizeError.value,'Falha de categorias');
    c.detalhes.value.conta_receber={id:1};await c.open();assert.equal(c.finalizeError.value,'');
});
test('POST bem sucedido seguido de falha de refresh nao apresenta falsa recusa de finalizacao',async()=>{
    const c=setup({refreshError:'Falha ao atualizar'});await c.open();c.finalizeError.value='anterior';await c.finish();
    assert.equal(c.finalizeOpen.value,false);assert.equal(c.finalizeError.value,'');assert.equal(c.requests.length,1);
});
test('normalizador historico rejeita alteracoes fora do hotfix e preserva P05',()=>{
    assert.equal(fonteAntesP05(path,source),execFileSync('git',['show','e4a31c87870d52f4a7409559ceae2c1bdd12ad14:'+path],{encoding:'utf8'}));
    assert.throws(()=>fonteAntesP05(path,source+'\n'),/P05 mudou fora do patch aprovado/);
    assert.throws(()=>fonteAntesP05(path,base),/P05 mudou fora do patch aprovado/);
});
