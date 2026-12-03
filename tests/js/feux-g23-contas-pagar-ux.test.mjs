import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { execFileSync } from 'node:child_process';
const read=p=>readFileSync(p,'utf8');
const old=p=>execFileSync('git',['show',`HEAD:${p}`],{encoding:'utf8'});
const root='resources/views/contas_pagar/';
const views=['index','create','edit','show'].map(x=>root+x+'.blade.php');
const count=(s,x)=>s.split(x).length-1;
const routeNames=s=>[...new Set([...s.matchAll(/route\(\s*'([^']+)'/g)].map(x=>x[1]))].sort();
const fields=s=>[...s.matchAll(/\bname="([^"]+)"/g)].map(x=>x[1]).sort();

test('G23 escopo restrito a quatro telas e import SCSS unico',()=>{
 for(const p of views){assert.match(read(p),/class="container cadastro feux-moderno sos-ds-page sos-ds-p03d [^"]+" data-feux-cp-g23/);}
 const app=read('resources/scss/_app.scss');
 assert.equal(count(app,"@use './_feux_contas_pagar_g23.scss';"),1);
});
test('G23 nao duplica formularios, campos nem altera rotas ou envios financeiros',()=>{
 for(const p of views){const s=read(p),prev=old(p);
  assert.deepEqual(routeNames(s),routeNames(prev),p);
  assert.deepEqual(fields(s),fields(prev),p);
  for(const m of ['<form','@csrf',"@method('PUT')", "@method('DELETE')",'@vite(', 'data-feux-form'])
   assert.equal(count(s,m),count(prev,m),`${p} : ${m}`);
 }
});
test('G23 preserva agenda por vencimento, filtros, nove colunas e links oficiais',()=>{
 const s=read(views[0]);
 for(const v of ['$gruposPorVencimento','$parcelasDoDia','$valorPago','$saldo','$estaCancelada','$estaPaga','$estaVencida','$parcelasPagar->links()','contas-pagar.show','contas-pagar.edit'])
  assert.ok(s.includes(v),v);
 assert.match(s,/feux-cp-g23__agenda-table/);
 assert.equal(count(s,'<table'),count(old(views[0]),'<table'));
 assert.equal(count(s,'<th'),count(old(views[0]),'<th'));
 assert.equal(count(s,'<button'),count(old(views[0]),'<button'));
});
test('G23 formularios mantem partial de compras, valor, vencimento e metodo PUT',()=>{
 const a=read(views[1]),b=read(views[2]),form=read(root+'_form.blade.php');
 assert.match(a,/@include\('contas_pagar\._form'\)/);
 assert.match(b,/@include\('contas_pagar\._form'\)/);
 assert.match(b,/@method\('PUT'\)/);
 for(const x of ['id="descricao"','id="valor"','id="fornecedor_id"','compras-vinculadas-resumo','id="data_vencimento"','id="observacoes"','compras-vinculadas-busca']) assert.ok(form.includes(x),x);
 for(const p of [views[1],views[2]])assert.equal(count(read(p),'type="submit"'),count(old(p),'type="submit"'));
});
test('G23 ficha preserva partials, scripts, cancelamento e operacoes financeiras',()=>{
 const s=read(views[3]),o=old(views[3]);
 for(const x of ["@include('contas_pagar.show._dados')","@include('contas_pagar.show._parcelas')","@include('contas_pagar.show._anexos')","@include('contas_pagar.show._pagamentos')","@include('contas_pagar.show._modais')","@vite('resources/js/conta-pagar.js')",'modalCancelarConta','feux-cp-g23-pagamentos']) assert.ok(s.includes(x),x);
 assert.equal(count(s,'<button'),count(o,'<button'));
 assert.equal(count(s,'<form'),count(o,'<form'));
 const pagamentos=read(root+'show/_pagamentos.blade.php');
 const parcelas=read(root+'show/_parcelas.blade.php');
 const anexos=read(root+'show/_anexos.blade.php');
 assert.match(pagamentos,/id="form-pagamento"/);
 assert.match(parcelas,/id="form-parcelas"/);
 assert.match(anexos,/anexosVinculos/);
});
test('G23 responsive CSS exclusivamente no modulo e sem duplicar operacoes',()=>{
 const css=read('resources/scss/_feux_contas_pagar_g23.scss');
 assert.match(css,/\.cadastro\[data-feux-cp-g23\]\s*\{/);
 assert.match(css,/\.cadastro\[data-feux-cp-g23-list\] \.feux-cp-g23__agenda-table tbody td:nth-child\(9\)::before/);
 assert.doesNotMatch(css,/(?:^|\n)\s*(?:html|body|:root|\.table)\s*\{/);
 assert.doesNotMatch(css,/@import.*https?:/);
 assert.match(read('docs/FEUX_G23_CONTAS_PAGAR_UX.md'),/QA real/i);
});
test('G23 permanece visual, sem escrita no banco ou regras de backend',()=>{
 const doc=read('docs/FEUX_G23_CONTAS_PAGAR_UX.md');
 assert.match(doc,/Somente frontend/i);
 assert.match(doc,/sem escrita no banco/i);
 assert.match(doc,/parcelas, pagamentos, estornos/i);
});
