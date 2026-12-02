import { normalizarShowP04 } from './helpers/feux-p04-preservacao.mjs';
import { backendIntegradoOuHistorico } from './helpers/feux-p02f-reconciliacao-rotas.mjs';
import { removerDuplicacaoD04 } from './helpers/feux-p02f-historico.mjs';
import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { execFileSync } from 'node:child_process';
const read = p => readFileSync(p,'utf8');
const original = p => execFileSync('git',['show',`5e6a189d467b58423896f560d3115ace64004332:${p}`],{encoding:'utf8'});
const main = read('resources/js/compras/vue/form-main.js');
const vue = read('resources/js/compras/vue/CompraFormWorkspace.vue');
const css = read('resources/css/compras/vue-form.css');
const entry = read('resources/js/compra.js');
const doc = read('docs/FEUX_VUE_P02C_COMPRAS_FORM_WORKSPACE.md');

test('P02C: Vue 3 montado no entry existente sem substituir formularios',()=>{
 assert.match(entry,/import inicializarWorkspaceFormularioCompra from '\.\/compras\/vue\/form-main\.js'/);
 assert.match(entry,/inicializarWorkspaceFormularioCompra\(\)/);
 assert.match(main,/import \{ createApp \} from 'vue'/);
 assert.match(main,/createApp\(CompraFormWorkspace/);
 assert.match(main,/root\.insertBefore\(mount, contract\.form\)/);
 assert.equal((entry.match(/inicializarWorkspaceFormularioCompra\(\)/g)||[]).length,1);
});
test('P02C: preserva contratos de create edit form e modulos operacionais',()=>{
 for(const p of ['resources/views/compra/create.blade.php','resources/views/compra/edit.blade.php','resources/views/compra/_form.blade.php','resources/js/compras/itens.js','resources/js/compras/anexos.js','resources/js/compras/chave-nfe.js','resources/js/compras/rascunho-sessao.js'])assert.equal(p === 'resources/views/compra/show.blade.php' ? normalizarShowP04(read(p)) : read(p), p === 'resources/views/compra/show.blade.php' ? removerDuplicacaoD04(original(p)) : original(p), p);
 for(const s of ['inicializarChaveNfe();','inicializarItensCompra();','inicializarAnexosCompra();','inicializarFeedbackFormulario();','inicializarRascunhoCompra();','inicializarFluxoG14();'])assert.ok(entry.includes(s),s);
});
test('P02C: preserve exactly original entry plus one import and mount',()=>{
 const before=original('resources/js/compra.js');
 const oldImport="import inicializarFluxoG14 from './compras/fluxo-ux-g14.js';";
 const oldCall='    inicializarFluxoG14();';
 const expected=before.replace(oldImport, oldImport+"\nimport inicializarWorkspaceFormularioCompra from './compras/vue/form-main.js';")
  .replace(oldCall,oldCall+'\n    inicializarWorkspaceFormularioCompra();');
 assert.equal(entry,expected);
});
test('P02C: contrato de montagem exige dados, CSRF e âncoras antes do Vue',()=>{
 for(const token of ['#fornecedor_id','#numero_nf','#data_entrada','#itens-container','#valor-total-exibicao','#btn-adicionar-item','input[name="_token"]','[data-feux-g14-salvar-topo][type="submit"]','feux-compra-g14-'])assert.ok(main.includes(token),token);
 assert.match(main,/if \(!contract\) return/);
});
test('P02C: em falha mantém o Blade operacional com CSS desligado',()=>{
 assert.ok(main.indexOf('app.mount(mount)')<main.indexOf("root.classList.add('sos-cf-active')"));
 for(const s of ['app?.unmount()',"root.classList.remove('sos-cf-active')",'mount.remove()'])assert.ok(main.includes(s),s);
 assert.match(css,/\.sos-cf-active > \.list-header/);
 assert.match(css,/#compra-form > \.feux-compras-g14__toolbar/);
});
test('P02C: formulários nativos continuam únicos e csrf/put preservados',()=>{
 const create=read('resources/views/compra/create.blade.php');
 const edit=read('resources/views/compra/edit.blade.php');
 for(const view of [create,edit]){
   assert.equal((view.match(/id="compra-form"/g)||[]).length,1);
   assert.match(view,/@csrf/);
 }
 assert.match(edit,/@method\('PUT'\)/);
 assert.doesNotMatch(vue,/<form\b|v-html|fetch\(|axios\.|\.submit\(/);
 assert.doesNotMatch(main,/fetch\(|axios\.|\.innerHTML\s*=/);
});
test('P02C: Vue solicita submissão por requestSubmit nativo mantendo validação',()=>{
 assert.match(vue,/form\.requestSubmit\(submit\)/);
 assert.match(vue,/submit\.click\(\)/);
 assert.match(vue,/type="button" @click="submitNative"/);
 assert.doesNotMatch(vue,/form\.submit\(/);
});
test('P02C: resumo é reativo e não recalcula valores financeiros',()=>{
 for(const s of ['#valor-total-exibicao','.compra-item','.item-produto-id','.item-quantidade','MutationObserver','scheduleRead','aria-live="polite"'])assert.ok(vue.includes(s),s);
 assert.match(vue,/total: total \|\| 'A calcular'/);
 assert.doesNotMatch(vue,/\bparseFloat\([^)]*(?:valor|preco|total)|\bfetch\(/);
});
test('P02C: quatro etapas no cadastro e três na edição',()=>{
 for(const s of ["id:'dados'","id:'itens'","id:'valores'","id:'anexos'",'...(!props.isEdit','goTo(step.id)','goTo(\'itens\')'])assert.ok(vue.includes(s),s);
 assert.match(vue,/Navegação do formulário de compra/);
});
test('P02C: adicionar produtos delega ao botão Blade nativo',()=>{
 assert.match(vue,/form\?\.querySelector\('#btn-adicionar-item'\)\?\.click\(\)/);
 assert.doesNotMatch(vue,/appendChild\(|removeChild\(/);
});
test('P02C: estilo moderno, contraste e responsividade escopados',()=>{
 for(const s of ['.sos-cf__hero','.sos-cf__metric','.sos-cf__nav','.sos-cf__progress','min-height:44px',':focus-visible','@media(max-width:620px)','@media(prefers-reduced-motion:reduce)'])assert.ok(css.includes(s),s);
 assert.doesNotMatch(css,/^\s*(?:body|html|\.cadastro)\s*\{/m);
});
test('P02C: sem modificação de backend, rotas, histórico financeiro e estoque',()=>{
 for(const p of ['app/Http/Controllers/CompraController.php','routes/web.php','resources/views/compra/show.blade.php','resources/views/compra/index.blade.php','resources/js/compras/show.js']) assert.equal(p === 'resources/views/compra/show.blade.php' ? normalizarShowP04(read(p)) : read(p), p === 'resources/views/compra/show.blade.php' ? removerDuplicacaoD04(original(p)) : backendIntegradoOuHistorico(p, original), p);
});
test('P02C: documento exige QA real antes de integração ou produção',()=>{
 for(const s of ['Vue 3','Blade','QA real','reconciliacao','sem deploy','anexos','Laravel'])assert.ok(doc.toLowerCase().includes(s.toLowerCase()),s);
});
