import test from 'node:test';
import assert from 'node:assert/strict';
import {readFileSync as read} from 'node:fs';
const form=read('resources/js/compras/vue/CompraFormWorkspace.vue','utf8');
const detail=read('resources/js/compras/vue/ComprasDetailHub.vue','utf8');
const bridge=read('resources/js/compras/vue/form-main.js','utf8');
const hook=read('resources/js/compras/vue/useBarraContextual.js','utf8');
const formCss=read('resources/css/compras/vue-form.css','utf8');
const detailCss=read('resources/css/compras/vue-detail.css','utf8');

test('S04A: barra contextual segue navbar real, scroll e menu mobile',()=>{
 for(const phrase of ["getElementById('header')",'getBoundingClientRect().bottom','window.scrollY > 0','.navbar-collapse.show','ResizeObserver','cancelAnimationFrame','onUnmounted']) assert.ok(hook.includes(phrase),phrase);
 assert.match(form,/v-show="barraVisivel"/);
 assert.match(detail,/v-show="barraVisivel"/);
 assert.match(formCss,/z-index:1028/);
 assert.match(detailCss,/z-index:1028/);
});
test('S04A: salvar delega somente ao formulario nativo com validacao',()=>{
 assert.match(form,/form\.requestSubmit\(submit\)/);
 assert.match(form,/data-feux-g14-salvar-topo/);
 assert.match(form,/@click="submitNative"/);
 assert.doesNotMatch(form,/\bfetch\(|axios\.|\.submit\(/);
});
test('S04A: detalhe utiliza somente operacoes expostas pelo Laravel',()=>{
 for(const phrase of [':form="nativeActions.start"',"statusCode==='conferindo' && canApprove",'data-bs-target="#modalAprovarCompra"',"openSection('anexos')"]) assert.ok(detail.includes(phrase),phrase);
 assert.doesNotMatch(detail,/<form\b|\bfetch\(|\.requestSubmit\(/);
});
test('S04A: rascunho voluntario vem apos Vue somente em mount valido',()=>{
 assert.ok(bridge.indexOf('mount.hidden = false;')<bridge.indexOf('mount.after(rascunho);'));
 assert.ok(bridge.includes("root.querySelector(':scope > .feux07-rascunho')"));
 assert.doesNotMatch(bridge,/window\.confirm\s*=|window\.alert\s*=/);
});
test('S04A: CSS responsivo escopado e controles preservados',()=>{
 for(const source of [formCss,detailCss]){assert.match(source,/:focus-visible/);assert.doesNotMatch(source,/\.feux07-rascunho\s*\{[^}]*display\s*:\s*none/);}
 assert.match(formCss,/\.sos-cf__sticky/);
 assert.match(detailCss,/\.sos-cd__sticky/);
});

// S04A V2: the two historical guards remain exact after stripping only approved edits.
import { fonteAntesS04A } from './helpers/sos-compras-s04a-historico.mjs';
import { execFileSync } from 'node:child_process';
const detailPath = 'resources/js/compras/vue/ComprasDetailHub.vue';
const originalDetail = () => execFileSync('git', ['show', '2ece4a34714bafad79861dfb8bf99567409359c2:'+detailPath], {encoding:'utf8'});
test('S04A V2: normalizacao reconstitui exatamente o cockpit canonico',()=>{
 assert.equal(fonteAntesS04A(detailPath,detail),originalDetail());
});
test('S04A V2: rejeita mudanca fora das tres insercoes',()=>{
 assert.throws(()=>fonteAntesS04A(detailPath,detail.replace("const focusMode = ref(false);","const focusMode = ref(true);")),/fora das tres/);
});
test('S04A V2: rejeita insercao modificada ou removida',()=>{
 assert.throws(()=>fonteAntesS04A(detailPath,detail.replace('Ações rápidas da compra','Ações diferentes')),/insercao autorizada/);
 assert.throws(()=>fonteAntesS04A(detailPath,originalDetail()),/insercao autorizada/);
});
test('S04A V2: rejeita duplicacao da importacao',()=>{
 const line="import { useBarraContextual } from './useBarraContextual.js';\n";
 assert.throws(()=>fonteAntesS04A(detailPath,detail+line),/insercao autorizada/);
});
test('S04A V2: nao modifica a fonte de nenhum outro arquivo protegido',()=>{
 for(const name of ['routes/web.php','resources/views/compra/show.blade.php','resources/js/notas/vue/NotasApp.vue','resources/js/financeiro/socios-parcelas.js']) assert.equal(fonteAntesS04A(name,detail),detail);
});
