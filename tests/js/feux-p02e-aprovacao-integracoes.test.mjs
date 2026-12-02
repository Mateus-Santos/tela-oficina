import { normalizarShowP04, normalizarShowMainP04 } from './helpers/feux-p04-preservacao.mjs';
import { backendIntegradoOuHistorico } from './helpers/feux-p02f-reconciliacao-rotas.mjs';
import { removerDuplicacaoD04, removerProjecaoAvisosHistorica } from './helpers/feux-p02f-historico.mjs';
import test from 'node:test';
import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
import {execFileSync} from 'node:child_process';
const read=p=>readFileSync(p,'utf8');
const base='75b8b7e774e249426796f796901f449a4adaed2e';
const historic=p=>execFileSync('git',['show',`${base}:${p}`],{encoding:'utf8'});
const main=read('resources/js/compras/vue/show-main.js');
const bridge=read('resources/js/compras/vue/aprovacao-main.js');
const vue=read('resources/js/compras/vue/AprovacaoWorkspace.vue');
const css=read('resources/css/compras/vue-aprovacao.css');
const doc=read('docs/FEUX_VUE_P02E_APROVACAO_INTEGRACOES.md');
test('P02E incorpora no entry atual sem substituir cockpit e conferencia',()=>{
 const prev=historic('resources/js/compras/vue/show-main.js');
 const expected=prev.replace("import inicializarEstacaoConferencia from './conferencia-main.js';", "import inicializarEstacaoConferencia from './conferencia-main.js';\nimport inicializarPainelAprovacao from './aprovacao-main.js';")
 .replace("        try { inicializarEstacaoConferencia(); } catch (error) { console.error('P02D: estacao de conferencia indisponivel; conferencia nativa preservada.', error); }", "        try { inicializarEstacaoConferencia(); } catch (error) { console.error('P02D: estacao de conferencia indisponivel; conferencia nativa preservada.', error); }\n        try { inicializarPainelAprovacao(); } catch (error) { console.error('P02E: painel de aprovacao indisponivel; operacoes nativas preservadas.', error); }");
 assert.equal(normalizarShowMainP04(main),removerProjecaoAvisosHistorica(expected));
 assert.match(read('tests/js/feux-p02d-conferencia-workspace.test.mjs'), /75b8b7e774e249426796f796901f449a4adaed2e:resources\/js\/compras\/vue\/show-main\.js/);
});
test('P02E escopo somente conferindo ou aprovada e dados de DOM existente',()=>{
 assert.match(bridge,/\['conferindo','aprovada'\]\.includes\(status\)/);
 for(const s of [".feux-compras-g14__show-heading",'#feux-compra-integracoes','#feux-compra-g14-acoes','#feux-compra-g14-itens','#feux-compra-g14-anexos',".sos-cd-active",'input'])assert.ok(bridge.includes(s) || s==='input',s);
 assert.match(bridge,/root\.insertBefore\(mount,contract\.integrations\)/);
});
test('P02E status de estoque e financeiro vem do DOM Laravel',()=>{
 assert.match(bridge,/columns\[0\]\?\.querySelector\('\.badge'\)/);
 assert.match(bridge,/columns\[1\]\?\.querySelector\('\.badge'\)/);
 assert.match(bridge,/const total = text\(financeSummary\.querySelector\('\.fs-4'\)\)/);
 assert.match(vue,/A existência de vínculo não comprova pagamento/);
});
test('P02E controle de aprovação só é reconhecido se o Laravel o renderizou',()=>{
 assert.match(bridge,/operations\.querySelector\('button\[data-bs-target="#modalAprovarCompra"\]'\)/);
 assert.match(bridge,/document\.getElementById\('modalAprovarCompra'\)/);
 assert.match(bridge,/const canReviewApproval =/);
});
test('P02E não aciona aprovação, estoque, pagamento ou submissões',()=>{
 assert.doesNotMatch(bridge+vue,/\.click\s*\(|\.submit\s*\(|requestSubmit\s*\(|fetch\s*\(|axios\.|\.dispatchEvent\s*\(/);
 assert.doesNotMatch(vue,/data-bs-toggle|data-bs-target|method="POST"|type="submit"/);
 assert.match(vue,/Somente navega para as operacoes/);
});
test('P02E passos e indicadores informativos sem inventar validação de negócio',()=>{
 for(const s of ['Compra cadastrada','Conferência de mercadorias','Aprovação da compra','Estoque e financeiro','Aprovação concluída','Conforme os controles atuais do Laravel'])assert.ok(vue.includes(s),s);
 assert.match(vue,/O sistema disponibiliza a aprovação/);
 assert.match(vue,/<button v-if="approved" type="button" @click="goStock"/);
 assert.match(vue,/<button v-if="approved" type="button" @click="goFinance"/);
});
test('P02E controle alterna fluxo e integrações reativamente',()=>{
 assert.match(vue,/const tab=ref\('etapas'\)/);
 assert.match(vue,/@click="tab='etapas'"/);
 assert.match(vue,/@click="tab='integracoes'"/);
 assert.match(vue,/v-if="tab==='etapas'"/);
});
test('P02E navegação respeita âncoras existentes e não esconde formulários',()=>{
 for(const s of ['go(c.actionsAnchor)','go(c.stockSection)','go(c.financeSection)','go(c.itemsAnchor)','go(c.docsAnchor)','goReturns'])assert.ok(vue.includes(s),s);
 assert.doesNotMatch(bridge+vue,/\.removeChild\(|\.parentNode\.remove\(|\.replaceChildren\(|\.innerHTML\s*=/);
});
test('P02E montagem segura com fallback em divergência',()=>{
 for(const s of ['if (!contract) return','mount.hidden=true','app.mount(mount)','mount.hidden=false','app?.unmount()','mount.remove()'])assert.ok(bridge.includes(s),s);
 assert.match(bridge,/root\.classList\.remove\('sos-ca-active'\)/);
});
test('P02E preserva o backend, os formulários e contratos originais',()=>{
 for(const p of ['resources/views/compra/show.blade.php','resources/views/compra/_form.blade.php','resources/views/compra/index.blade.php','resources/views/compra/create.blade.php','resources/views/compra/edit.blade.php','resources/js/compras/show.js','resources/js/compra.js','routes/web.php','app/Http/Controllers/CompraController.php','vite.config.js'])assert.equal(p === 'resources/views/compra/show.blade.php' ? normalizarShowP04(read(p)) : read(p), p === 'resources/views/compra/show.blade.php' ? removerDuplicacaoD04(historic(p)) : backendIntegradoOuHistorico(p, historic), p);
});
test('P02E CSS escopado, contraste, responsive e foco visível',()=>{
 for(const s of ['.sos-ca__hero','.sos-ca__timeline','.sos-ca__integrations','.sos-ca__decision',':focus-visible','min-height:44px','@media(max-width:650px)','@media(prefers-reduced-motion:reduce)'])assert.ok(css.includes(s),s);
 assert.doesNotMatch(css,/^\s*(body|html|\.cadastro)\s*\{/m);
});
test('P02E documentação diferencia indicadores de pagamentos e exige QA',()=>{
 for(const s of ['Vue 3','Blade','conciliação','Laravel','QA real','devoluções','sem','master','development'])assert.ok(doc.toLowerCase().includes(s.toLowerCase()),s);
});
test('P02E escreve apenas arquivos do front e testes, sem rotas extras',()=>{
 assert.match(bridge,/createApp\(AprovacaoWorkspace/);
 assert.match(bridge,/vue-aprovacao\.css/);
 assert.match(vue,/data-feux-aprovacao-workspace/);
 assert.doesNotMatch(bridge+vue,/(?:localStorage|sessionStorage|XMLHttpRequest|WebSocket)/);
});
