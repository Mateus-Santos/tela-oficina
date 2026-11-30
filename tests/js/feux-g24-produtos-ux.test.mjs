import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { execFileSync } from 'node:child_process';
const read=p=>readFileSync(p,'utf8');
const old=p=>execFileSync('git',['show',`HEAD:${p}`],{encoding:'utf8'});
const root='resources/views/produto/';
const pages=['listarproduto_unificado.blade.php','cadastroproduto.blade.php','editarproduto.blade.php','showproduto.blade.php','showcatalogo.blade.php'].map(n=>root+n);
const count=(s,x)=>s.split(x).length-1;
const routes=s=>[...s.matchAll(/route\(\s*'([^']+)'/g)].map(x=>x[1]).sort();
const inputs=s=>[...s.matchAll(/<(?:input|select|textarea)\b[^>]*\bname="([^"]+)"/gs)].map(x=>x[1]).sort();

test('G24 altera apenas a apresentação das cinco views administrativas alvo',()=>{
 for(const p of pages){assert.match(read(p),/data-feux-produtos-g24/);}
 const app=read('resources/scss/_app.scss');
 assert.equal(count(app,"@use './_feux_produtos_g24.scss';"),1);
});
test('G24 conserva nomes de rotas, campos HTML, forms, CSRF e scripts',()=>{
 for(const p of pages){
   const s=read(p),o=old(p);
   assert.deepEqual(routes(s),routes(o),p);
   assert.deepEqual(inputs(s),inputs(o),p);
   for(const token of ['<form','@csrf',"@method(",'@vite(', '<livewire:', 'type="submit"']){
     assert.equal(count(s,token),count(o,token),`${p} / ${token}`);
   }
 }
});
test('G24 listagem real usa coleção unificada e mantém origem física separada da referência externa',()=>{
 const s=read(pages[0]);
 for(const v of ['$produtos->total()', '@forelse($produtos as $item)', '$item->operacional', '$item->quantidade', '$item->estoque_fornecedor', '$item->sugerido', 'produto-barcode', 'catalogo_id', 'feux-prod-g24-resultados']) assert.ok(s.includes(v),v);
 assert.match(s,/Cadastro da oficina/);
 assert.match(s,/Referência externa · sem estoque físico cadastrado/);
 assert.equal(count(s,'<article'),count(old(pages[0]),'<article'));
 assert.equal(count(s,'<form'),count(old(pages[0]),'<form'));
 assert.match(s,/route\('produtos\.catalogo\.similares'/);
 assert.match(s,/route\('produtos\.destroy'/);
});
test('G24 mantém página legada fora do escopo e preserva CSS por página',()=>{
 const other='resources/views/produto/listarproduto.blade.php';
 assert.equal(read(other),old(other));
 assert.match(read('resources/scss/produto_lista_entry.scss'),/@use '\.\/_listarproduto\.scss';/);
 assert.match(read(pages[0]),/@vite\('resources\/scss\/produto_lista_entry\.scss'\)/);
});
test('G24 formulário Livewire, upload, método PUT e JS oficial permanecem',()=>{
 const a=read(pages[1]),b=read(pages[2]);
 for(const s of [a,b]) {
   assert.match(s,/<livewire:produto\.form-produto/);
   assert.match(s,/id="form-produto"/);
   assert.match(s,/enctype="multipart\/form-data"/);
   assert.match(s,/@vite\(\['resources\/js\/produto\/cadProduto\.js'\]\)/);
 }
 assert.match(b,/@method\('PUT'\)/);
 assert.match(a,/route\('produtos\.store'\)/);
 assert.match(b,/route\('produtos\.update'/);
});
test('G24 ficha operacional preserva imagens, catálogo, atributos e compatibilidades',()=>{
 const s=read(pages[3]);
 for(const v of ['feux-prod-g24-resumo','feux-prod-g24-catalogo','feux-prod-g24-atributos','feux-prod-g24-aplicacoes','$galeria','@foreach', 'Aplicações veiculares','Compatibilidades detalhadas',"@include('produto.partials.similares-modal')"]) assert.ok(s.includes(v),v);
 assert.equal(count(s,'<form'),count(old(pages[3]),'<form'));
 assert.equal(count(s,'data-bs-toggle="modal"'),count(old(pages[3]),'data-bs-toggle="modal"'));
});
test('G24 ficha externa não é convertida automaticamente em cadastro da oficina',()=>{
 const s=read(pages[4]);
 for(const v of ['feux-prod-g24-catalogo-detalhes','feux-prod-g24-catalogo-aplicacoes','Habilitar para compras e notas','sem cadastro operacional','Disponibilidade sujeita a confirmação', '$aplicacoesTecnicas->links()']) assert.ok(s.includes(v),v);
 assert.equal(count(s,'<form'),count(old(pages[4]),'<form'));
 assert.equal(count(s,'@csrf'),count(old(pages[4]),'@csrf'));
});
test('G24 CSS é escopado; navegação mobile acessível e sem controles globais',()=>{
 const s=read('resources/scss/_feux_produtos_g24.scss');
 assert.match(s,/\.cadastro\[data-feux-produtos-g24\]\s*\{/);
 assert.match(s,/min-height:\s*2\.75rem/);
 assert.match(s,/@media \(max-width: 767\.98px\)/);
 assert.doesNotMatch(s,/(?:^|\n)\s*(?:body|html|:root|\.table|form|input|button)\s*\{/);
 assert.doesNotMatch(s,/@import.*https?:/);
});
test('G24 é frontend apenas, sem escrita no banco nem mudança de regra de estoque',()=>{
 const s=read('docs/FEUX_G24_PRODUTOS_UX.md');
 assert.match(s,/Somente frontend/i);
 assert.match(s,/sem escrita no banco/i);
 assert.match(s,/estoque físico/i);
 assert.match(s,/QA real/i);
});
