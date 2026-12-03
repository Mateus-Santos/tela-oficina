import test from 'node:test';
import assert from 'node:assert/strict';
import {fonteAntesP05} from './helpers/sos-notas-p05-historico.mjs';
import { readFileSync } from 'node:fs';
import { execFileSync } from 'node:child_process';
import { removerDuplicacaoD04, removerProjecaoAvisosHistorica } from './helpers/feux-p02f-historico.mjs';
const read = path => readFileSync(path, 'utf8');
const blade=read('resources/views/compra/show.blade.php');
const main=read('resources/js/compras/vue/show-main.js');
const view=read('resources/js/compras/vue/ComprasDetailHub.vue');
const bridge=read('resources/js/compras/vue/aprovacao-main.js');
const approval=read('resources/js/compras/vue/AprovacaoWorkspace.vue');
const css=read('resources/css/compras/vue-aprovacao.css');

test('P02F: D04 tem somente um aviso de valor liquido e pendencias',()=>{
  assert.equal(blade.split('@php\n    $d04ValorLiquido = app(').length-1,1);
  assert.equal(blade.split('Valor líquido reconhecido:').length-1,1);
  assert.equal(blade.split('abatimento financeiro PENDENTE.').length-1,1);
  assert.match(blade,/if \(\$compra->devolucoes\(\)->where\('modalidade', 'documental'\)->exists\(\)\)/);
});
test('P02F: avisos oficiais ficam visiveis no Blade, sem projeção duplicada no cockpit',()=>{
  assert.doesNotMatch(main,/alerts: Array\.from\(root\.querySelectorAll/);
  assert.doesNotMatch(view,/sos-cd__notices|alerts\.length/);
  assert.match(blade,/session\('success'\)/);
  assert.match(blade,/session\('error'\)/);
  assert.doesNotMatch(main,/alert\.hidden|alert\.removeChild\(|alert\.remove\(\)/);
});
test('P02F: seções de estoque e financeiro navegadas individualmente pelo DOM Laravel',()=>{
  assert.match(bridge,/stockSection: columns\[0\] \|\| null, financeSection: columns\[1\] \|\| null/);
  assert.match(bridge,/columns\.length !== 2/);
  assert.match(approval,/function goStock\(\)\{go\(c\.stockSection\);\}/);
  assert.match(approval,/function goFinance\(\)\{go\(c\.financeSection\);\}/);
  assert.match(approval,/node\.focus\(\{preventScroll:true\}\)/);
  assert.match(css,/scroll-margin-top:115px/);
});
test('P02F: nenhum controle de operacao financeira e criado ou executado',()=>{
  assert.doesNotMatch(bridge+approval, /\.click\s*\(|\.submit\s*\(|requestSubmit\s*\(|fetch\s*\(|axios\.|\.dispatchEvent\s*\(/);
  assert.doesNotMatch(approval,/<form\b|type="submit"|data-bs-toggle|data-bs-target/);
  for(const route of ["route('compras.estoque', $compra)","route('compras.gerar-conta', $compra)","route('compras.conferir', $compra)"])assert.ok(blade.includes(route),route);
  assert.match(blade,/@csrf/);
});
test('P02F: comparacoes historicas rejeitam qualquer diferenca fora das correcoes autorizadas',()=>{
  const bloco='@php\n    $d04ValorLiquido = app(';
  assert.equal(removerDuplicacaoD04(`X\n${bloco}a\n${bloco}a\nY`),`X\n${bloco}a\nY`);
  assert.throws(()=>removerDuplicacaoD04(`X\n${bloco}a\n${bloco}b\nY`),/divergentes/);
  const source=`x\n        alerts: Array.from(root.querySelectorAll(':scope > .alert')).slice(0, 3)\n            .map(el => ({label: text(el), danger: el.classList.contains('alert-danger')}))\n            .filter(el => el.label),\ny`;
  assert.equal(removerProjecaoAvisosHistorica(source),'x\ny');
});
test('P02F: documentação registra limites de QA, status real e nenhuma escrita no backend',()=>{
  const doc=read('docs/FEUX_VUE_P02F_CORRECOES_SEGURAS.md');
  for(const word of ['P02F','P02E','Blade','Vue 3','frontend','QA real','reconciliacao','sem deploy','D04'])assert.match(doc,new RegExp(word,'i'));
});

const EDITS_CSS_P02F = [
  ["    --sos-text-link: #1855ad;\n", "    --sos-text-link: #1855ad;\n    --sos-text-link-hover: #113d7f;\n    --sos-text-media-muted: #617894;\n"],
  ["color:#1855ad !important; text-decoration:underline; text-underline-offset:2px;", "color:var(--sos-text-link) !important; text-decoration:underline; text-underline-offset:2px;"],
  [".sos-produto-opcao__detalhes a:hover {color:#113d7f !important;}", ".sos-produto-opcao__detalhes a:hover {color:var(--sos-text-link-hover) !important;}"],
  [".sos-produto-opcao__alerta {color:#80520e !important;", ".sos-produto-opcao__alerta {color:var(--sos-text-warning) !important;"],
  ["    color: #1855ad !important;", "    color: var(--sos-text-link) !important;"],
  ["    color: #113d7f !important;", "    color: var(--sos-text-link-hover) !important;"],
  ["color:#176343;font-weight:700;", "color:var(--sos-text-success);font-weight:700;"],
  ["color:#617894; }", "color:var(--sos-text-media-muted); }"],
];

// Trava estrita: todo o CSS de Notas deve resultar SOMENTE dos oito edits
// autorizados sobre a ancora P02E. Qualquer alteracao adicional reprova.
test('P02F: CSS de Notas preservado integralmente fora dos tokens autorizados', () => {
  const base = execFileSync('git', [
    'show', 'da93a746ddb66a2082bdd822dd3572a72171b02f:resources/css/notas/vue.css'
  ], { encoding: 'utf8' });
  const substituicoes = EDITS_CSS_P02F;
  let esperado = base;
  for (const [antes, depois] of substituicoes) {
    assert.equal(esperado.split(antes).length - 1, 1, `Edicao historica nao unica: ${antes}`);
    esperado = esperado.replace(antes, depois);
  }
  assert.equal(fonteAntesP05('resources/css/notas/vue.css', read('resources/css/notas/vue.css')), esperado);
});
