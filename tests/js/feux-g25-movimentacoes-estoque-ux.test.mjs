import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { execFileSync } from 'node:child_process';
const p='resources/views/estoque/movimentacoes.blade.php';
const read=f=>readFileSync(f,'utf8');
const before=f=>execFileSync('git',['show',`HEAD:${f}`],{encoding:'utf8'});
const count=(s,v)=>s.split(v).length-1;
const routes=s=>[...s.matchAll(/route\(\s*'([^']+)'/g)].map(v=>v[1]).sort();
const fields=s=>[...s.matchAll(/<(?:input|select|textarea)\b[^>]*\bname="([^"]+)"/gs)].map(v=>v[1]).sort();

test('G25 modifica somente a view administrativa de movimentacoes com CSS proprio',()=>{
 const s=read(p),app=read('resources/scss/_app.scss');
 assert.match(s,/data-feux-mov-g25/);
 assert.equal(count(app,"@use './_feux_movimentacoes_estoque_g25.scss';"),1);
 assert.match(s,/feux-mov-g25__table/);
});
test('G25 preserva todos os filtros e rotas de navegacao existentes',()=>{
 const s=read(p),o=before(p);
 assert.deepEqual(fields(s),fields(o));
 assert.deepEqual(routes(s),routes(o));
 const antesG25 = execFileSync('git',['show',`2b12af7b42874c02ad9926548f2a60afd5d7c2f6:${p}`],{encoding:'utf8'});
 assert.deepEqual(routes(s),[...routes(antesG25),'estoque.index'].sort());
 for(const f of ['produto_id','produto','tipo','data_inicio','data_fim']) assert.match(s,new RegExp(`name="${f}"`));
 assert.equal(count(s,'<x-filtros-container'),count(o,'<x-filtros-container'));
 assert.equal(count(s,'<x-slot:primary>'),count(o,'<x-slot:primary>'));
 assert.equal(count(s,'<x-slot:advanced>'),count(o,'<x-slot:advanced>'));
});
test('G25 preserva registros, tabela unica, campos e paginacao',()=>{
 const s=read(p),o=before(p);
 for(const marker of ['@foreach($movimentacoes as $movimentacao)','<table','<tbody','<tr','<td','@switch($movimentacao->tipo)','@case(\'entrada\')','@case(\'saida\')','@case(\'ajuste\')','->hasPages()','->links()'])
   assert.equal(count(s,marker),count(o,marker),marker);
 assert.match(s,/\$movimentacoes->total\(\)/);
 assert.match(s,/feux-mov-g25-historico/);
});
test('G25 preserva origem documental real sem confundir ID tecnico e documento',()=>{
 const s=read(p),o=before(p);
 for(const marker of ['\\App\\Models\\CompraItem','\\App\\Models\\CompraDevolucaoItem','\\App\\Models\\NotasItem','\\App\\Models\\Compra','\\App\\Models\\Nota','Compra indisponível','Devolução da Compra #','Nota #','Manual','Registro de origem indisponível'])
    assert.equal(count(s,marker),count(o,marker),marker);
 for(const route of ['compras.show','notas.show']) assert.ok(routes(s).includes(route));
});
test('G25 mantém sinal e saldo do registro original, sem alterar cálculos',()=>{
 const s=read(p),o=before(p);
 for(const marker of ['$saldoAnterior','$saldoPosterior','$diferenca','$sinal','$classeQuantidade','$movimentacao->quantidade','$movimentacao->valor_unitario','$movimentacao->observacoes'])
   assert.equal(count(s,marker),count(o,marker),marker);
 assert.match(s,/\$saldoPosterior - \$saldoAnterior/);
});
test('G25 nao adiciona formularios de escrita, scripts nem chamadas de controller',()=>{
 const s=read(p),o=before(p);
 for(const marker of ['<form','@csrf',"@method(",'@vite(','<script','wire:','type="submit"'])
    assert.equal(count(s,marker),count(o,marker),marker);
 assert.equal(count(s,'@foreach($movimentacoes as $movimentacao)'),1);
});
test('G25 estilo responsivo cobre as oito colunas sem seletor global',()=>{
 const s=read('resources/scss/_feux_movimentacoes_estoque_g25.scss');
 assert.match(s,/\.cadastro\[data-feux-mov-g25\]/);
 assert.match(s,/@media \(max-width: 767\.98px\)/);
 for(let i=1;i<=8;i++) assert.match(s,new RegExp(`&:nth-child\\(${i}\\)::before`));
 assert.match(s,/min-height:\s*2\.75rem/);
 assert.doesNotMatch(s,/(?:^|\n)\s*(?:body|html|:root|\.table|form|input|button)\s*\{/);
 assert.doesNotMatch(s,/@import.*https?:/);
});
test('G25 documenta sem escrita no banco e exige QA real',()=>{
 const s=read('docs/FEUX_G25_MOVIMENTACOES_ESTOQUE_UX.md');
 for(const re of [/somente frontend/i,/sem escrita no banco/i,/origem documental/i,/QA real/i,/development/i]) assert.match(s,re);
});
