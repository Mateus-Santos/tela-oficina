import { normalizarShowP04 } from './helpers/feux-p04-preservacao.mjs';
import { backendIntegradoOuHistorico } from './helpers/feux-p02f-reconciliacao-rotas.mjs';
import { removerDuplicacaoD04 } from './helpers/feux-p02f-historico.mjs';
import test from 'node:test';
import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
import {execFileSync} from 'node:child_process';
const read=p=>readFileSync(p,'utf8');
const previous=p=>execFileSync('git',['show',`d7af62eeb18dca48cce645923b9f3bb6efcd9bd7:${p}`],{encoding:'utf8'});
const current=read('resources/js/compras/show.js');
const old=previous('resources/js/compras/show.js');
const main=read('resources/js/compras/vue/show-main.js');
const app=read('resources/js/compras/vue/ComprasDetailHub.vue');
const css=read('resources/css/compras/vue-detail.css');
const doc=read('docs/FEUX_VUE_P02B_COMPRAS_DETALHE.md');

test('P02B importa a tela Vue pelo mesmo entry Show; nao muda Blade nem Vite',()=>{
 assert.equal(current.replace("import inicializarPainelDetalheVue from './vue/show-main.js';\n",'').replace('    inicializarPainelDetalheVue();\n',''),old);
 assert.match(current,/inicializarPainelDetalheVue\(\)/);
 assert.match(main,/createApp\(ComprasDetailHub, dados\)/);
 assert.match(app,/<script setup>/);
 assert.match(app,/data-feux-compras-detail-hub/);
 assert.equal(read('vite.config.js'),previous('vite.config.js'));
 assert.equal(normalizarShowP04(read('resources/views/compra/show.blade.php')),removerDuplicacaoD04(previous('resources/views/compra/show.blade.php')));
});
test('P02B preserva todos os scripts legados antes de montar painel',()=>{
 for(const n of ['inicializarAprovacaoCompra','inicializarGeracaoContaCompra','inicializarConferenciaCompra','inicializarResumoAprovacao']){
  assert.match(current,new RegExp(n+'\\(\\)'));
  assert.ok(current.indexOf(n+'()') < current.indexOf('inicializarPainelDetalheVue()'),n);
 }
});
test('P02B extrai dados do proprio Blade e rejeita HTML inesperado',()=>{
 for(const n of ['.feux-compras-g14__show-toolbar','.list-header','.feux-compras-v2__navegacao','Dados da nota fiscal','Resumo financeiro','#feux-compra-g14-itens','#feux-compra-g14-anexos','#feux-compra-g14-acoes'])assert.ok(main.includes(n),n);
 assert.match(main,/if \(!nf \|\| !fornecedor \|\| !valor \|\| !itens \|\| !anexos\) return null/);
 assert.doesNotMatch(main,/\bfetch\(|\baxios\.|innerHTML\s*=/);
});
test('P02B nao cria operacoes de dinheiro, estoque ou anexos no Vue',()=>{
 assert.doesNotMatch(app,/<form\b|fetch\(|axios\.|v-html|form\.submit\(/);
 assert.match(main,/sameOrigin/);
 assert.match(main,/url.origin === window.location.origin/);
 assert.match(main,/button\[data-bs-target="#modalAprovarCompra"\]/);
 assert.match(main,/find\(a => text\(a\) === 'Editar'\)/);
 assert.match(app,/data-bs-target="#modalAprovarCompra"/);
});
test('P02B mantem CSRF, metodos e form de todas as operacoes nativas',()=>{
 const view=read('resources/views/compra/show.blade.php');
 for(const token of ['@csrf',"route('compras.conferir', $compra)","route('compras.estoque', $compra)","route('compras.cancelar', $compra)","route('compras.estornar', $compra)",'data-feux-conferencia-v3','#modalAprovarCompra'])assert.ok(view.includes(token),token);
 assert.equal(normalizarShowP04(view),removerDuplicacaoD04(previous('resources/views/compra/show.blade.php')));
});
test('P02B preserva fallback se Vue nao montar ou nao tiver dados',()=>{
 assert.match(main,/if \(!dados\) return/);
 assert.ok(main.indexOf('app.mount(mount)')<main.indexOf("root.classList.add('sos-cd-active')"));
 assert.match(main,/app\?\.unmount\(\)/);
 assert.match(main,/root.classList.remove\('sos-cd-active'\)/);
 assert.match(main,/mount.remove\(\)/);
 assert.match(css,/> \.list-header/);
 assert.match(css,/\.sos-cd-active/);
});
test('P02B oferece navegação contextual sem deslocar formulários',()=>{
 for(const s of ['resumo','itens','anexos','devolucoes','integracoes','operacoes'])assert.ok(app.includes(s),s);
 assert.match(app,/scrollIntoView/);
 assert.match(app,/IntersectionObserver/);
 assert.match(app,/aria-label="Navegação da compra"/);
 assert.doesNotMatch(main,/appendChild\(.*card|\.removeChild\(/);
});
test('P02B redesenha cockpit com indicadores e hierarquia visual real',()=>{
 for(const n of ['sos-cd__hero','sos-cd__steps','sos-cd__stats','sos-cd__stat--amount','sos-cd__navigation','sos-cd__status']){
  assert.ok(app.includes(n)||css.includes(n),n);
 }
 assert.match(app,/Valor total da NF/);
 assert.match(app,/Estoque e financeiro/);
 assert.match(app,/Visão compacta/);
});
test('P02B CSS escopado com contraste, foco, toque e responsividade',()=>{
 assert.match(css,/\.sos-cd__hero/);
 assert.match(css,/min-height:44px/);
 assert.match(css,/:focus-visible/);
 assert.match(css,/@media\(max-width:620px\)/);
 assert.match(css,/@media\(prefers-reduced-motion:reduce\)/);
 assert.doesNotMatch(css,/^\s*(?:body|html|\.cadastro)\s*\{/m);
});
test('P02B nao modifica backend; alteracao D04 permitida testada separadamente',()=>{
 for(const f of ['app/Http/Controllers/CompraController.php','routes/web.php','resources/views/compra/index.blade.php','resources/views/compra/create.blade.php','resources/views/compra/edit.blade.php'])assert.equal(read(f),backendIntegradoOuHistorico(f, previous),f);
});
test('P02B documenta escopo hibrido e exige QA real',()=>{
 for(const t of ['Vue 3','Blade','Conferência','anexos','estoque','financeiro','reconciliacao','QA real','sem deploy'])assert.ok(doc.toLowerCase().includes(t.toLowerCase()),t);
});
