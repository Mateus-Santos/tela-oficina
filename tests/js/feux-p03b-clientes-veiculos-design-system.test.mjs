import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { execFileSync } from 'node:child_process';

const read = p => readFileSync(p, 'utf8');
const baseline = p => execFileSync('git', ['show', `HEAD:${p}`], {encoding:'utf8'});
const count = (s,t) => s.split(t).length - 1;
const routes = s => [...new Set([...s.matchAll(/route\(\s*'([^']+)'/g)].map(m=>m[1]))].sort();
const fields = s => [...s.matchAll(/\bname="([^"]+)"/g)].map(m=>m[1]).sort();
const pages = [
  'resources/views/cliente/listarcliente.blade.php',
  'resources/views/cliente/cadastrocliente.blade.php',
  'resources/views/cliente/editarcliente.blade.php',
  'resources/views/cliente/showcliente.blade.php',
  'resources/views/veiculo/listarveiculo.blade.php',
  'resources/views/veiculo/cadastroveiculos.blade.php',
  'resources/views/veiculo/editarveiculos.blade.php',
  'resources/views/veiculosclientes/listarveiculosclientes.blade.php',
  'resources/views/veiculosclientes/cadastroveiculosclientes.blade.php',
  'resources/views/veiculosclientes/editarveiculosclientes.blade.php'
];

test('P03B adota o design system sem alterar rotas, campos e formas de submissao',()=>{
  for(const path of pages){
    const a=read(path),b=baseline(path);
    assert.match(a,/sos-ds-page sos-ds-p03b/,path);
    assert.deepEqual(routes(a),routes(b),`${path}: rotas`);
    assert.deepEqual(fields(a),fields(b),`${path}: campos`);
    for(const mark of ['<form','@csrf',"@method('PUT')","@method('PATCH')","@method('DELETE')",'@vite('])
      assert.equal(count(a,mark),count(b,mark),`${path}: ${mark}`);
  }
});
test('P03B redesenha listagens com hero, metricas, filtros, resultados e mobile',()=>{
 for(const [p,paginator] of [
   [pages[0],'$clientes'],[pages[4],'$veiculos'],[pages[7],'$veiculosclientes']]) {
   const s=read(p);
   assert.match(s,/eyebrow=/);
   assert.match(s,/description=/);
   assert.equal(count(s,'<x-sos-ds.metric'),3,p);
   assert.match(s,/sos-ds-panel--filters/);
   assert.match(s,/sos-ds-panel--results/);
   assert.ok(s.includes(paginator+'->total()'),p);
   assert.match(s,/d-lg-none/);
   assert.match(s,/d-lg-block/);
 }
});
test('P03B edicao e cadastro preservam seletores e validacoes',()=>{
 for(const p of [pages[1],pages[2],pages[5],pages[6],pages[8],pages[9]]){
   const s=read(p);
   assert.match(s,/eyebrow=/);
   assert.match(s,/description=/);
   assert.match(s,/@csrf/);
 }
 for(const p of [pages[8],pages[9]]){
   assert.match(read(p),/veiculosclientes\._form/);
   assert.match(read(p),/feux-vc-g19__toolbar/);
 }
 assert.match(read('resources/views/veiculosclientes/_form.blade.php'),/<livewire:cliente\.seletor-cliente/);
 assert.match(read('resources/views/veiculosclientes/_form.blade.php'),/<livewire:veiculo\.seletor-veiculo/);
 assert.match(read(pages[3]),/loadMissing\('veiculosClientes\.veiculo\.montadora'\)/);
});
test('P03B CSS apenas opt-in, contraste e mobile',()=>{
 const css=read('resources/scss/_feux_design_system_p03b.scss');
 const entry=read('resources/scss/_feux_ui_base_p00.scss');
 assert.equal(count(entry,"@use './_feux_design_system_p03b.scss';"),1);
 assert.match(css,/\.cadastro\.feux-moderno\.sos-ds-page\.sos-ds-p03b/);
 assert.match(css,/--sos-ds-border/);
 assert.match(css,/:focus-visible/);
 assert.match(css,/prefers-reduced-motion/);
 assert.match(css,/@media\(max-width:767\.98px\)/);
 assert.doesNotMatch(css,/^\s*(html|body|\.card|\.btn|table)\s*\{/m);
});
