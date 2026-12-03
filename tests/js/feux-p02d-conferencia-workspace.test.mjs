import { normalizarShowP04 } from './helpers/feux-p04-preservacao.mjs';
import { backendIntegradoOuHistorico } from './helpers/feux-p02f-reconciliacao-rotas.mjs';
import { removerDuplicacaoD04 } from './helpers/feux-p02f-historico.mjs';
import test from 'node:test';
import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
import {execFileSync} from 'node:child_process';
const read=p=>readFileSync(p,'utf8');
const base='0f09295ce2e41bd23b0cb6d2059e703c151ff62a';
const historic=p=>execFileSync('git',['show',`${base}:${p}`],{encoding:'utf8'});
const main=execFileSync('git',['show','75b8b7e774e249426796f796901f449a4adaed2e:resources/js/compras/vue/show-main.js'],{encoding:'utf8'});
const bridge=read('resources/js/compras/vue/conferencia-main.js');
const view=read('resources/js/compras/vue/ConferenciaWorkspace.vue');
const css=read('resources/css/compras/vue-conferencia.css');
const doc=read('docs/FEUX_VUE_P02D_CONFERENCIA.md');

test('P02D: integra ao P02B sem modificar show.js, Blade ou Vite',()=>{
 const prev=historic('resources/js/compras/vue/show-main.js');
 const expected=prev.replace("import ComprasDetailHub from './ComprasDetailHub.vue';", "import ComprasDetailHub from './ComprasDetailHub.vue';\nimport inicializarEstacaoConferencia from './conferencia-main.js';")
 .replace("        root.classList.add('sos-cd-active');\n        mount.hidden = false;", "        root.classList.add('sos-cd-active');\n        mount.hidden = false;\n        // O painel operacional e independente: uma falha nao desativa o cockpit P02B.\n        try { inicializarEstacaoConferencia(); } catch (error) { console.error('P02D: estacao de conferencia indisponivel; conferencia nativa preservada.', error); }");
 assert.equal(main,expected);
 for(const p of ['resources/js/compras/show.js','resources/views/compra/show.blade.php','vite.config.js']) assert.equal(p === 'resources/views/compra/show.blade.php' ? normalizarShowP04(read(p)) : read(p), p === 'resources/views/compra/show.blade.php' ? removerDuplicacaoD04(historic(p)) : historic(p), p);
});
test('P02D: monta somente com contrato valido e montagem Vue completa',()=>{
 for(const s of [".cadastro.feux-compras-g14.sos-cd-active", "form[data-feux-conferencia-v3]", "#feux-compra-g14-itens", "input[name=\"_token\"]", "const tr = Array.from(form.querySelectorAll('table tbody tr'))", "ids.has(match[1])", "app.mount(mount)", "mount.hidden=false"] )assert.ok(bridge.includes(s),s);
 assert.match(bridge,/createApp\(ConferenciaWorkspace/);
 assert.match(view,/<script setup>/);
 assert.match(view,/data-feux-estacao-conferencia/);
});
test('P02D: usa somente campos nativos dos itens, nao altera payload',()=>{
 for(const s of ['quantidade_conferida','quantidade_avariada','quantidade_aceita','observacao_divergencia','data-feux-quantidade-nf']) assert.ok(bridge.includes(s),s);
 assert.doesNotMatch(bridge,/\bfetch\(|axios\.|\.submit\(|requestSubmit\(|innerHTML\s*=/);
 assert.doesNotMatch(view,/\bfetch\(|axios\.|requestSubmit\(|<form\b|v-html|form\.submit\(|line\.(?:qty|damaged|accepted|reason)\.value\s*=/);
});
test('P02D: nao duplica aprovacao e respeita autorizacao Laravel',()=>{
 assert.match(bridge,/button\[data-bs-target="#modalAprovarCompra"\]/);
 assert.match(bridge,/document\.querySelector\('#modalAprovarCompra'\)/);
 assert.match(view,/v-if="canApprove"/);
 assert.doesNotMatch(view,/data-bs-toggle="modal"|data-bs-target="#modalAprovarCompra"/);
 assert.match(view,/Aprovação disponível na tela original/);
});
test('P02D: contagem de preenchidos inclui o zero, sem calcular impostos ou estoque',()=>{
 assert.match(view,/value=texto\(node\)/);
 assert.match(view,/const filled=received!==null/);
 assert.match(view,/Math\.abs\(received-line\.expected\)>0\.0001/);
 assert.doesNotMatch(view,/valor_total|vlr_total|frete|parcelas|estoqueLancado|\baxios\b/);
});
test('P02D: painel reage a input e change e libera listeners',()=>{
 for(const s of ["addEventListener('input',schedule", "addEventListener('change',schedule", "removeEventListener('input',schedule)", "removeEventListener('change',schedule)", 'cancelAnimationFrame'])assert.ok(view.includes(s),s);
});
test('P02D: navega com foco para input de recebimento original',()=>{
 assert.match(view,/line\.qty\.focus\(\{preventScroll:true\}\)/);
 assert.match(view,/line\.row\.scrollIntoView/);
 assert.match(view,/@click="goTo\(item\)"/);
});
test('P02D: pesquisa e filtros nao escondem linhas do formulario oficial',()=>{
 for(const s of ["view.value==='pendentes'", "view.value==='revisar'", 'search.value.trim()', 'filtered.length'])assert.ok(view.includes(s),s);
 assert.doesNotMatch(view,/\.row\.hidden\s*=|\.row\.style\.|\.row\.remove\(/);
 assert.match(view,/Os campos originais continuam disponíveis abaixo/);
});
test('P02D: contraste, foco, mobile e modo de movimento reduzido isolados',()=>{
 for(const s of ['.sos-ce__hero','.sos-ce__stats','.sos-ce__item','.sos-ce__search',':focus-visible','min-height:44px','@media(max-width:620px)','@media(prefers-reduced-motion:reduce)'])assert.ok(css.includes(s),s);
 assert.doesNotMatch(css,/^\s*(?:body|html|\.cadastro)\s*\{/m);
});
test('P02D: falhas preservam cockpit e conferencia Blade',()=>{
 assert.ok(main.indexOf('mount.hidden = false')<main.indexOf('inicializarEstacaoConferencia()'));
 assert.match(bridge,/if \(!contract\) return/);
 assert.match(bridge,/app\?\.unmount\(\)/);
 assert.match(bridge,/mount\.remove\(\)/);
 assert.match(bridge,/root\.classList\.remove\('sos-ce-active'\)/);
});
test('P02D: nao altera contratos de backend ou operacoes existentes',()=>{
 for(const p of ['app/Http/Controllers/CompraController.php','routes/web.php','resources/views/compra/index.blade.php','resources/views/compra/create.blade.php','resources/views/compra/edit.blade.php','resources/js/compra.js','resources/views/compra/_form.blade.php']) assert.equal(p === 'resources/views/compra/show.blade.php' ? normalizarShowP04(read(p)) : read(p), p === 'resources/views/compra/show.blade.php' ? removerDuplicacaoD04(historic(p)) : backendIntegradoOuHistorico(p, historic), p);
});
test('P02D: exige QA real e reconciliacao antes de producao',()=>{
 for(const t of ['Vue 3','Blade','QA real','reconciliacao','sem deploy','financeiro','Laravel','aprovação'])assert.ok(doc.toLowerCase().includes(t.toLowerCase()),t);
});
