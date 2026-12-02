import { normalizarShowP04 } from './helpers/feux-p04-preservacao.mjs';
import { backendIntegradoOuHistorico } from './helpers/feux-p02f-reconciliacao-rotas.mjs';
import { removerDuplicacaoD04 } from './helpers/feux-p02f-historico.mjs';
import test from 'node:test';
import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
import {execFileSync} from 'node:child_process';
const read=p=>readFileSync(p,'utf8');
const previous=p=>execFileSync('git',['show',`e9f5d1504dd7847749cf9b650b0bdd6d9da8fa8d:${p}`],{encoding:'utf8'});
const view='resources/views/compra/index.blade.php';
const blade=read(view),old=previous(view);
const main=read('resources/js/compras/vue/main.js');
const component=read('resources/js/compras/vue/ComprasWorkspace.vue');
const css=read('resources/css/compras/vue-workspace.css');
const count=(s,x)=>s.split(x).length-1;

test('P02A: workspace Vue efetivo, nao apenas ajuste SCSS no Blade',()=>{
 assert.match(main,/createApp\(ComprasWorkspace, dados\)/);
 assert.match(component,/<script setup>/);
 assert.match(component,/data-feux-compras-app/);
 assert.match(component,/<main class="sos-cw"/);
 assert.match(blade,/data-feux-compras-workspace-vue/);
 assert.match(blade,/@vite\('resources\/js\/compras\/vue\/main\.js'\)/);
 assert.match(read('vite.config.js'),/resources\/js\/compras\/vue\/main\.js/);
});
test('P02A: conserva integralmente listagem Blade, links oficiais e operacoes',()=>{
 for(const n of ['compras.index','compras.create','compras.show','compras.edit','compras.destroy'])
  assert.equal(count(blade,`route('${n}'`),count(old,`route('${n}'`)+(n==='compras.index'||n==='compras.create'?1:0),n);
 for(const v of ['@csrf',"@method('DELETE')",'@foreach($gruposPorData','indicadores-integracao','status-compra','@if($compras->isEmpty())'])
  assert.equal(count(blade,v),count(old,v),v);
 assert.match(main,/fallback\.hidden = true/);
 assert.ok(main.indexOf('app.mount(root)')<main.indexOf('fallback.hidden = true'));
 assert.match(main,/catch \(error\)/);
});
test('P02A: apenas dados renderizados e autorizados alimentam interface',()=>{
 assert.match(main,/export function lerComprasRenderizadas\(/);
 assert.match(main,/\.table-responsive table tbody tr/);
 assert.match(main,/document\.querySelector\('\.cadastro\.feux-listagem-compras'\)/);
 assert.match(main,/url\.origin === window\.location\.origin/);
 assert.doesNotMatch(main,/fetch\(|axios\.|\.innerHTML\s*=/);
 assert.doesNotMatch(component,/v-html|fetch\(|axios\./);
});
test('P02A: filtros GET conservam cinco parametros e navegacao do servidor',()=>{
 for(const n of ['numero_nf','fornecedor_id','status','data_inicio','data_fim'])assert.ok(main.includes(`'${n}'`));
 assert.match(component,/:action="filterAction" method="GET"/);
 assert.match(component,/:name="f.name"/);
 assert.match(component,/:href="q.href"/);
 assert.match(main,/\.pagination li/);
 assert.match(main,/serverPager/);
 assert.match(component,/:href="p.href"/);
});
test('P02A: a busca local explicita nao promete consulta global',()=>{
 assert.match(component,/const search = ref\(''\)/);
 assert.match(component,/const listed = computed\(/);
 assert.match(component,/filtra apenas esta página/);
 assert.match(component,/const layout = ref\('cards'\)/);
 assert.match(component,/:aria-pressed="layout === 'list'"/);
});
test('P02A: CSRF, metodo DELETE e confirmacao preservados somente onde autorizados',()=>{
 assert.match(main,/input\[name="_token"\]/);
 assert.match(main,/delMethod === 'DELETE'/);
 assert.match(main,/if \(remove && !entry\.deleteAction\) return null/);
 assert.match(component,/:action="row.deleteAction" method="POST"/);
 assert.match(component,/name="_token" :value="row.deleteToken"/);
 assert.match(component,/name="_method" value="DELETE"/);
 assert.match(component,/window\.confirm/);
});
test('P02A: integrações estoque/financeiro seguem os textos e descricoes do servidor',()=>{
 assert.match(main,/estoqueTitle = badges\[0\]/);
 assert.match(main,/financeiroTitle = badges\[1\]/);
 assert.match(main,/notifications = Array\.from/);
 assert.match(component,/notifications\.length/);
 assert.match(component,/:title="row.estoqueTitle"/);
 assert.match(component,/:title="row.financeiroTitle"/);
 assert.match(read('app/Http/Controllers/CompraController.php'),/integracao_estoque_status/);
});
test('P02A: tipografia, contraste, responsividade e foco visivel escopados',()=>{
 assert.match(css,/\.sos-cw__hero/);
 assert.match(css,/font-size:1rem/);
 assert.match(css,/min-height:44px/);
 assert.match(css,/:focus-visible/);
 assert.match(css,/@media\(max-width:620px\)/);
 assert.doesNotMatch(css,/^\s*(?:html|body|\.cadastro|\.form-label)\s*\{/m);
});
test('P02A: nao altera controlador, regras financeiras, estoque ou rotas',()=>{
 for(const p of ['app/Http/Controllers/CompraController.php','routes/web.php',
  'resources/views/compra/show.blade.php','resources/views/compra/create.blade.php',
  'resources/views/compra/edit.blade.php','resources/views/compra/_form.blade.php'])
  assert.equal(p === 'resources/views/compra/show.blade.php' ? normalizarShowP04(read(p)) : read(p), p === 'resources/views/compra/show.blade.php' ? removerDuplicacaoD04(previous(p)) : backendIntegradoOuHistorico(p, previous), p);
});
test('P02A: documenta QA navegador, fallback, limites e revisao antes do PR',()=>{
 const doc=read('docs/FEUX_VUE_P02A_COMPRAS_WORKSPACE.md');
 for(const s of ['Vue 3','Blade','QA real','sem deploy','reconciliacao','estoque','financeiro'])
  assert.ok(doc.toLowerCase().includes(s.toLowerCase()),s);
});
