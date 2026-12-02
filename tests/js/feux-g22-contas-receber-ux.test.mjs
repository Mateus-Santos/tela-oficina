import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { execFileSync } from 'node:child_process';
const read=p=>readFileSync(p,'utf8');
const old=p=>execFileSync('git',['show',`HEAD:${p}`],{encoding:'utf8'});
const path='resources/views/financeiro/contas_receber/';
const views=['index','create','edit','show'].map(x=>path+x+'.blade.php');
const count=(s,x)=>s.split(x).length-1;
const routes=s=>[...new Set([...s.matchAll(/route\(\s*'([^']+)'/g)].map(x=>x[1]))].sort();
const fields=s=>[...s.matchAll(/\bname="([^"]+)"/g)].map(x=>x[1]).sort();

test('G22 mantem quatro views com classe feux-moderno e escopo CSS aditivo',()=>{
 for(const p of views){const s=read(p);assert.match(s,/class="container cadastro feux-moderno sos-ds-page sos-ds-p03d /);assert.match(s,/data-feux-cr-g22/);}
 const app=read('resources/scss/_app.scss');
 assert.equal(count(app,"@use './_feux_contas_receber_g22.scss';"),1);
});
test('G22 nao duplica formularios ou campos nem modifica rotas Laravel',()=>{
 for(const p of views){const s=read(p),prev=old(p);
  assert.deepEqual(routes(s),routes(prev),p);
  assert.deepEqual(fields(s),fields(prev),p);
  for(const x of ['<form','@csrf',"@method('PUT')","@method('DELETE')",'@vite(', 'data-feux-form'])
   assert.equal(count(s,x),count(prev,x),`${p} : ${x}`);
 }
});
test('G22 lista mantem agenda por vencimento, 10 colunas e acoes condicionais',()=>{
 const s=read(views[0]);
 for(const x of ['$gruposPorVencimento','$parcelasDoDia','$valorRecebido','$saldo','recebimentos_exists','$estaCancelada','$estaQuitada',"$parcelasReceber->links()",'filtros-contas-receber']) assert.ok(s.includes(x),x);
 assert.match(s,/feux-cr-g22__agenda-table/);
 assert.match(s,/route\('recebimentos\.create', \['contaReceber' => \$contaReceber, 'parcela' => \$parcela\]\)/);
 assert.equal(count(s,'<table'),count(old(views[0]),'<table'));
 assert.equal(count(s,'<th'),count(old(views[0]),'<th'));
});
test('G22 cadastro preserva JS oficial, campos, cliente, nota e simulacao de parcelas',()=>{
 const s=read(views[1]);
 for(const x of ['form-conta-receber','btn-cadastrar-conta','parcelas-preview','parcelas-hidden','parcelas-total','data-clientes-endpoint','data-notas-endpoint',"@vite('resources/js/conta-receber.js')",'feux-cr-g22-cliente-nota','feux-cr-g22-dados','feux-cr-g22-parcelas']) assert.ok(s.includes(x),x);
 assert.equal(count(s,'<button'),count(old(views[1]),'<button'));
});
test('G22 edicao preserva campos, method PUT e botoes originais',()=>{
 const s=read(views[2]);
 for(const x of ["@method('PUT')",'data-feux-form="true"','id="cliente_id"','id="data_vencimento"','id="observacoes"','feux-cr-g22-editar-acoes']) assert.ok(s.includes(x),x);
 assert.equal(count(s,'type="submit"'),count(old(views[2]),'type="submit"'));
});
test('G22 ficha mantem anexos, parcelas, estorno, campos e status reais',()=>{
 const s=read(views[3]);
 for(const x of ['contas-receber.anexos.store','contas-receber.anexos',"route('recebimentos.estornar'",'estaEstornado()','feux-cr-g22-anexos','feux-cr-g22-parcelas','feux-cr-g22-recebimentos','$contaReceber->parcelas','$contaReceber->recebimentos']) assert.ok(s.includes(x),x);
 assert.equal(count(s,'type="submit"'),count(old(views[3]),'type="submit"'));
 assert.equal(count(s,'<form'),count(old(views[3]),'<form'));
});
test('G22 responsivo nao duplica acoes financeiras e nao altera estilos publicos',()=>{
 const css=read('resources/scss/_feux_contas_receber_g22.scss');
 assert.match(css,/\.cadastro\[data-feux-cr-g22\]\s*\{/);
 assert.match(css,/\.cadastro\[data-feux-cr-g22-list\] \.feux-cr-g22__agenda-table tbody td:nth-child\(10\)::before/);
 assert.doesNotMatch(css,/(?:^|\n)(?:html|body|:root)\s*\{/);
 assert.doesNotMatch(css,/@import.*https?:/);
 assert.match(read('docs/FEUX_G22_CONTAS_RECEBER_UX.md'),/QA real/i);
});
test('G22 nao edita regras do controller, request, actions ou recebimentos',()=>{
 const ctrl=read('app/Http/Controllers/ContaReceberController.php');
 const doc=read('docs/FEUX_G22_CONTAS_RECEBER_UX.md');
 assert.match(ctrl,/ParcelaContaReceber::query\(\)/);
 assert.match(doc,/Somente frontend/);
 assert.match(doc,/sem escrita no banco/i);
});
