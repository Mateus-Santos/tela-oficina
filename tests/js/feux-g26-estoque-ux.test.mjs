import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { execFileSync } from 'node:child_process';
const root='resources/views/estoque/';
const read=p=>readFileSync(p,'utf8');
const before=p=>execFileSync('git',['show',`HEAD:${p}`],{encoding:'utf8'});
const count=(s,v)=>s.split(v).length-1;
const routes=s=>[...s.matchAll(/route\(\s*'([^']+)'/g)].map(x=>x[1]).sort();
const fields=s=>[...s.matchAll(/<(?:input|select|textarea)\b[^>]*\bname="([^"]+)"/gs)].map(x=>x[1]).sort();
const forms=s=>[...s.matchAll(/<form\b[^>]*>/gs)].map(x=>x[0].replace(/\s+/g,' ')).sort();

test('G26 lista estoque preservando o unico loop, tabela e paginacao',()=>{
 const path=root+'index.blade.php',s=read(path),o=before(path);
 for(const marker of ['@foreach($produtos as $produto)','<table','<tbody','<tr','<td','->hasPages()','->links()'])
  assert.equal(count(s,marker),count(o,marker),marker);
 assert.match(s,/data-feux-est-g26/);
 assert.match(s,/feux-est-g26__table/);
 assert.match(s,/\$produtos->total\(\)/);
});
test('G26 filtros, GET e links da lista preservados sem endpoints novos',()=>{
 const p=root+'index.blade.php',s=read(p),o=before(p);
 assert.deepEqual(fields(s),fields(o));
 assert.deepEqual(routes(s),routes(o));
 for(const v of ['produto_id','nome','codigo','codigo_fabricante','codigo_barras','situacao','marca','status','imagem'])
   assert.ok(s.includes(`name="${v}"`),v);
 for(const v of ['<x-filtros-container','<x-slot:primary>','<x-slot:advanced>','@csrf','@method(','<form'])
   assert.equal(count(s,v),count(o,v),v);
});
test('G26 preserva saldo fisico, minimo, status e links individuais',()=>{
 const p=root+'index.blade.php',s=read(p),o=before(p);
 for(const marker of ['$produto->quantidade','$produto->estoque_minimo','$produto->status','\'zerado\'','\'baixo\'','\'normal\'','estoque.movimentacoes.index','estoque.saida','estoque.ajuste','produtos.show','produtos.edit'])
   assert.equal(count(s,marker),count(o,marker),marker);
 assert.match(s,/feux-est-g26-resumo/);
 assert.match(s,/feux-est-g26-filtros/);
 assert.match(s,/feux-est-g26-produtos/);
});
test('G26 saida e ajuste preservam campos, CSRF e operacoes originais',()=>{
 for(const name of ['saida','ajuste']){
  const p=root+name+'.blade.php',s=read(p),o=before(p);
  assert.deepEqual(fields(s),fields(o));
  assert.deepEqual(forms(s),forms(o));
  assert.deepEqual(routes(s),routes(o));
  for(const marker of ['@csrf','@method(','<form','type="submit"','data-feux-form="true"','@error(','@enderror'])
   assert.equal(count(s,marker),count(o,marker),`${name}: ${marker}`);
  assert.match(s,/feux-est-g26-operacao/);
  assert.match(s,/feux-est-g26-resumo-produto/);
 }
});
test('G26 saida nao modifica quantidade, observacoes, minimo e estoque atual',()=>{
 const p=root+'saida.blade.php',s=read(p),o=before(p);
 for(const marker of ['estoque.registrarSaida','name="quantidade"','name="observacoes"','min="0.001"','step="0.001"','\$produto->quantidade','\$produto->estoque_minimo','\$produto->preco_uni'])
  assert.equal(count(s,marker),count(o,marker),marker);
});
test('G26 ajuste preserva a nota de origem, preview e regras JavaScript',()=>{
 const p=root+'ajuste.blade.php',s=read(p),o=before(p);
 for(const marker of ['estoque.registrarAjuste','\$notaOrigem','id="novo_saldo"','id="estoque-atual"','id="resultado-ajuste"','id="btn-registrar-ajuste"','step="0.001"','name="observacoes"','<script>','</script>','novoSaldo - estoqueAtual'])
  assert.equal(count(s,marker),count(o,marker),marker);
 assert.equal(s.slice(s.indexOf('<script>')),o.slice(o.indexOf('<script>')));
});
test('G26 nao introduz insercao, ajuste automatico ou novo formulario',()=>{
 for(const name of ['index','saida','ajuste']){
  const p=root+name+'.blade.php',s=read(p),o=before(p);
  for(const marker of ['<form','@csrf','@method(','<script','@vite(','wire:','@foreach('])
   assert.equal(count(s,marker),count(o,marker),`${name}:${marker}`);
 }
 const index=read(root+'index.blade.php');
 assert.doesNotMatch(index,/route\('estoque\.entrada'/);
});
test('G26 SCSS isolado contempla oito colunas e respeita componentes fora do escopo',()=>{
 const s=read('resources/scss/_feux_estoque_g26.scss');
 const app=read('resources/scss/_app.scss');
 assert.equal(count(app,"@use './_feux_estoque_g26.scss';"),1);
 assert.match(s,/\.cadastro\[data-feux-est-g26\]/);
 assert.match(s,/@media \(max-width: 767\.98px\)/);
 for(let i=1;i<=8;i++) assert.match(s,new RegExp(`&:nth-child\\(${i}\\)::before`));
 assert.match(s,/min-height:\s*2\.75rem/);
 assert.doesNotMatch(s,/(?:^|\n)\s*(?:body|html|:root|\.table|form|input|button)\s*\{/);
 assert.doesNotMatch(s,/@import\s+.*https?:/);
});
test('G26 documentacao explica origem, sem escrita no banco e QA real',()=>{
 const d=read('docs/FEUX_G26_ESTOQUE_UX.md');
 for(const p of [/somente frontend/i,/sem escrita no banco/i,/saldo f[ií]sico/i,/compras/i,/QA real/i,/development/i])
  assert.match(d,p);
});
