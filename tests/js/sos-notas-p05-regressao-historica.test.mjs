import test from 'node:test';
import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
import {fonteAntesP05} from './helpers/sos-notas-p05-historico.mjs';

const arquivos = [
 'resources/js/notas/vue/NotasApp.vue',
 'resources/js/notas/vue/components/NotaForm.vue',
 'resources/css/notas/vue.css',
];
test('P05: alteracoes reais conferidas e mudancas futuras nao sao mascaradas pelo baseline',()=>{
 for(const p of arquivos){
    const source=readFileSync(p,'utf8');
    assert.notEqual(fonteAntesP05(p,source),source,p);
    assert.throws(()=>fonteAntesP05(p,source+'\n'),/P05 mudou fora do patch aprovado/,p);
 }
});
