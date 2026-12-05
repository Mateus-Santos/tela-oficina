import {fonteAntesS04A} from './helpers/sos-compras-s04a-historico.mjs';
import test from 'node:test';
import assert from 'node:assert/strict';
import {fonteAntesP05} from './helpers/sos-notas-p05-historico.mjs';
import {semEstiloVisualRelease} from './helpers/sos-release-layout-historico.mjs';
import {readFileSync} from 'node:fs';
import {execFileSync} from 'node:child_process';

const read = (path) => readFileSync(path, 'utf8');
const p03g = execFileSync('git', ['log', '-1', '--format=%H', 'HEAD', '--', 'docs/FEUX_P03G_SOCIOS_DESIGN_SYSTEM.md'], {encoding:'utf8'}).trim();
const baseline = /^[a-f0-9]{40}$/.test(p03g) ? `${p03g}^` : 'HEAD';
const prior = (path) => execFileSync('git',['show', `${baseline}:${path}`],{encoding:'utf8'});
const prefix='resources/views/financeiro/socios/';
const pages = ['index','show','conta','receber-index','receber-show'];
const other = ['_anexos'];
const allowedActions = [
  'socios-financeiro.store',
  'socios-financeiro.contas.store',
  'socios-financeiro.contas.parcelas.update',
  'socios-financeiro.contas.anexos.store',
  'socios-financeiro.pagamentos.store',
  'socios-financeiro.pagamentos.estornar',
  'socios-financeiro.retiradas.store',
  'socios-financeiro.retiradas.estornar',
  'socios-financeiro.receber.store',
  'socios-financeiro.receber.recebimentos.store',
  'socios-financeiro.receber.recebimentos.estornar',
  'anexos.update',
  'anexos.destroy',
];
const vals = (source,regex) => [...source.matchAll(regex)].map(x=>x[1]).sort();
const formContracts = source => ({
  routes: vals(source,/<form\b[^>]*\baction="\{\{\s*route\('([^']+)'/gs),
  methods: vals(source,/<form\b[^>]*\bmethod="([^"]+)"/gs).map(x=>x.toUpperCase()),
  fields: vals(source,/\bname="([^"]+)"/g),
  csrf: source.split('@csrf').length-1,
  methodSpoof: vals(source,/@method\('([^']+)'\)/g),
  formCount: source.split('<form').length-1,
  endFormCount: source.split('</form>').length-1,
  perms: vals(source,/@(?:if|endif|foreach|endforeach|forelse|endforelse|else|empty)\b/g),
});

test('P03G cobre todas as telas de Sócios e partial de anexos sem trocar Laravel por APIs',()=>{
  for (const page of pages) {
    const text=read(`${prefix}${page}.blade.php`);
    assert.match(text,new RegExp(`data-feux-socios="${page}"`),page);
    assert.match(text,/<x-socios-page-header\b/);
    assert.match(text,/<nav class="sos-socios__quicknav" aria-label=/);
    assert.match(text,/sos-socios__metrics/);
    assert.match(text,/sos-socios__panel/);
  }
  const anexos=read(`${prefix}_anexos.blade.php`);
  assert.match(anexos,/<section class="card sos-socios__panel sos-socios__attachments/);
  assert.match(anexos,/id="socios-anexos"/);
  const header=read('resources/views/components/socios-page-header.blade.php');
  for(const token of ['{{ $title }}','{{ $subtitle }}','{{ $backUrl }}','sos-socios__hero','<h1'])
    assert.ok(header.includes(token),token);
});

test('P03G preserva rotas de escrita, nomes dos campos, CSRF, metodos e diretivas financeiras',()=>{
  for (const page of [...pages,...other]){
    const path=`${prefix}${page}.blade.php`;
    assert.deepEqual(formContracts(read(path)),formContracts(prior(path)),page);
  }
  const all=pages.concat(other).map(n=>read(`${prefix}${n}.blade.php`)).join('\n');
  for(const route of allowedActions) assert.ok(all.includes(`route('${route}'`),route);
  assert.doesNotMatch(all, /fetch\(|axios\.|@click=|v-model|localStorage/);
  assert.match(read(`${prefix}conta.blade.php`),/data-socios-edicao data-valor-conta-centavos/);
  assert.match(read(`${prefix}show.blade.php`),/data-socios-cadastro/);
  assert.match(read(`${prefix}show.blade.php`),/data-personalizar-parcelas/);
  assert.match(read(`${prefix}show.blade.php`),/data-resumo-parcelas/);
});

test('P03G deixa todas as tabelas legiveis sem duplicar formularios no mobile',()=>{
  const expected={index:1,show:3,conta:3,'receber-index':1,'receber-show':2,_anexos:1};
  for(const [page,num] of Object.entries(expected)){
    const source=read(`${prefix}${page}.blade.php`);
    assert.equal((source.match(/data-socios-table="/g)||[]).length,num,page);
    for(const td of source.matchAll(/<td\b[^>]*>/g)) {
      assert.ok(/data-label="[^"]+"|sos-socios__empty/.test(td[0]),`${page}: ${td[0]}`);
      assert.ok(!(td[0].match(/\bclass=/g)||[]).slice(1).length,`classe duplicada: ${td[0]}`);
    }
  }
  const css=read('resources/scss/_feux_design_system_p03g_socios.scss');
  for(const token of ['@media (max-width: 767.98px)','@media (max-width: 375px)','content: attr(data-label)','focus-visible','min-width: 0','prefers-reduced-motion','--sos-ds-border'])
    assert.ok(css.includes(token),token);
  assert.match(css,/^\.cadastro\.feux-moderno\.sos-ds-page\.sos-socios\s*\{/m);
  assert.doesNotMatch(css,/^(?:body|html|\.container|\.card|\.btn)\s*\{/m);
});

test('P03G apenas importa o estilo opt-in e não altera arquivos protegidos do backend/Notas/Compras',()=>{
  const shared=read('resources/scss/_feux_ui_base_p00.scss');
  assert.ok(shared.startsWith("@use './_feux_design_system_p03g_socios.scss';\n"));
  assert.equal(shared.replace("@use './_feux_design_system_p03g_socios.scss';\n",''),prior('resources/scss/_feux_ui_base_p00.scss'));
  for(const p of [
    'resources/js/financeiro/socios-parcelas.js',
    'resources/views/compra/show.blade.php',
    'resources/js/compras/vue/ComprasDetailHub.vue',
    'resources/js/notas/vue/NotasApp.vue',
    'resources/views/notas_item/vue/index.blade.php',
    'resources/views/layouts/layout.blade.php',
  ]) {
    const atual = read(p);
    if (p === 'resources/js/financeiro/socios-parcelas.js') {
      // Bridge S01/S02: a entrada consolidada preserva os contratos anteriores do P03G.
      assert.match(atual, /^import '\.\/socios-renegociacao\.js';\n/);
      assert.equal(fonteAntesP05(p, atual.replace(/^import '\.\/socios-renegociacao\.js';\n/, '')), prior(p), p);
    } else assert.equal(fonteAntesP05(p, semEstiloVisualRelease(p, fonteAntesS04A(p, atual))), prior(p), p);
  }
  for (const nome of ['contas.valor.update','receber.valor.update','contas.reprogramar','receber.reprogramar']) assert.ok(read('routes/web.php').includes('socios-financeiro.'+nome),nome);
});

test('P03G documenta homologacao real, limites das regras financeiras e backend paralelo',()=>{
  const doc=read('docs/FEUX_P03G_SOCIOS_DESIGN_SYSTEM.md');
  const qa=read('docs/FEUX_P03G_MATRIZ_QA_SOCIOS.md');
  for(const token of ['320','375','390','768','Laravel','QA','backend']) assert.ok((doc+qa).includes(token),token);
  for(const token of ['retirada','estorno','anexo','parcelas','permiss']) assert.ok((doc+qa).toLowerCase().includes(token),token);
});
