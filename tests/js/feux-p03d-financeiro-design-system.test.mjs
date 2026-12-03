import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { execFileSync } from 'node:child_process';

const read = path => readFileSync(path, 'utf8');
const old = path => execFileSync('git', ['show', `HEAD:${path}`], {encoding: 'utf8'});
const root = 'resources/views/';
const pages = [
  ...['index', 'create', 'edit', 'show'].map(name => `${root}financeiro/contas_receber/${name}.blade.php`),
  ...['index', 'create', 'edit', 'show'].map(name => `${root}contas_pagar/${name}.blade.php`),
];
const count = (text, fragment) => text.split(fragment).length - 1;
const routes = text => [...text.matchAll(/route\(\s*'([^']+)'/g)].map(m => m[1]).sort();
const fields = text => [...text.matchAll(/\bname="([^"]+)"/g)].map(m => m[1]).sort();

test('P03D: oito telas adotam o Design System e exibem um cabeçalho com contexto', () => {
  for (const path of pages) {
    const now = read(path);
    assert.match(now, /sos-ds-page sos-ds-p03d sos-ds-p03d--(?:list|form|detail) sos-ds-p03d--(?:pagaveis|recebiveis)/, path);
    assert.match(now, /<x-list-header\s/, path);
    assert.match(now, /eyebrow="Financeiro \/ /, path);
    assert.match(now, /description="[^"]+"/, path);
    assert.match(now, /sos-ds-p03d__nav/, path);
  }
});

test('P03D: preserva integralmente rotas, campos e formulários financeiros', () => {
  for (const path of pages) {
    const now = read(path), base = old(path);
    assert.deepEqual(routes(now), routes(base), `rotas: ${path}`);
    assert.deepEqual(fields(now), fields(base), `campos: ${path}`);
    for (const fragment of ['<form', '</form>', '@csrf', "@method('PUT')", "@method('DELETE')", '@vite(', 'data-feux-form', '<button', 'type="submit"']) {
      assert.equal(count(now, fragment), count(base, fragment), `${fragment}: ${path}`);
    }
  }
});

test('P03D: contas a receber mantêm cálculo de resumos, agenda e recebimentos', () => {
  const index = read(pages[0]), detail = read(pages[3]);
  for (const fragment of ['$resumo', '$parcelasReceber', '$gruposPorVencimento', '$valorRecebido', '$saldo', 'filtros-contas-receber', 'feux-cr-g22-agenda']) assert.ok(index.includes(fragment), fragment);
  for (const fragment of ['feux-cr-g22-anexos', 'feux-cr-g22-parcelas', 'feux-cr-g22-recebimentos', "route('recebimentos.estornar'", 'estaEstornado()']) assert.ok(detail.includes(fragment), fragment);
  assert.match(index, /aria-label="Indicadores de contas a receber"/);
  assert.match(index, /sos-ds-p03d__filters/);
});

test('P03D: contas a pagar mantêm vínculos de compra, cancelamento e pagamentos', () => {
  const index = read(pages[4]), create = read(pages[5]), edit = read(pages[6]), detail = read(pages[7]);
  for (const fragment of ['$resumo', '$parcelasPagar', '$gruposPorVencimento', '$valorPago', '$saldo', 'feux-cp-g23-agenda']) assert.ok(index.includes(fragment), fragment);
  assert.match(create, /@include\('contas_pagar\._form'\)/);
  assert.match(edit, /@include\('contas_pagar\._form'\)/);
  for (const fragment of ['_dados', '_parcelas', '_anexos', '_pagamentos', '_modais', 'modalCancelarConta']) assert.ok(detail.includes(fragment), fragment);
});

test('P03D: indicadores e filtros preservam variáveis financeiras vindas do servidor', () => {
  const receivable = read(pages[0]);
  const payable = read(pages[4]);
  for (const fragment of ["$resumo['valor_total']", "$resumo['total_vencido']", "$resumo['em_aberto']"]) assert.ok(receivable.includes(fragment), fragment);
  for (const fragment of ["$resumo['total_pago']", "$resumo['total_em_aberto']", "$resumo['total_vencido']"]) assert.ok(payable.includes(fragment), fragment);
  for (const content of [receivable, payable]) {
    assert.match(content, /sos-ds-p03d__section-head/);
    assert.match(content, /<x-filtros-container/);
  }
});

test('P03D: SCSS é opt-in e não oculta controles ou substitui autorização do Laravel', () => {
  const css = read('resources/scss/_feux_design_system_p03d.scss');
  assert.match(css, /^\.cadastro\.feux-moderno\.sos-ds-page\.sos-ds-p03d\s*\{/m);
  assert.match(css, /@media \(max-width: 767\.98px\)/);
  assert.match(css, /@media \(max-width: 420px\)/);
  assert.match(css, /focus-visible/);
  assert.match(css, /prefers-reduced-motion/);
  assert.doesNotMatch(css, /display:\s*none|visibility:\s*hidden|pointer-events:\s*none\s*;?\s*\}/);
  assert.doesNotMatch(css, /@import\s+url|https?:\/\//);
  const entry = read('resources/scss/_feux_ui_base_p00.scss');
  assert.equal(count(entry, "@use './_feux_design_system_p03d.scss';"), 1);
});

test('P03D: preserva Notas, Compras, backend, banco e scripts financeiros', () => {
  // Confirma que a mudança só ocorre nas 8 views e CSS/testes/documentação.
  // P03D agora e um commit consolidado; o diff relevante e o historico P03D,
  // nao as modificacoes de trabalho de um lote visual posterior.
  // Ancorar o lote no commit que introduziu sua documentação, não em HEAD^.
  // Isso impede que um patch visual posterior seja confundido com P03D.
  const commit=execFileSync('git',['log','-1','--format=%H','HEAD','--','docs/FEUX_P03D_FINANCEIRO_DESIGN_SYSTEM.md'],{encoding:'utf8'}).trim();
  assert.match(commit,/^[a-f0-9]{40}$/);
  const changes = execFileSync('git', ['diff', '--name-only', `${commit}^`, commit], {encoding:'utf8'}).trim().split('\n').filter(Boolean);
  assert.ok(changes.length > 0);
  for (const path of changes) {
    assert.ok(path.startsWith('resources/views/financeiro/contas_receber/') ||
      path.startsWith('resources/views/contas_pagar/') ||
      path.startsWith('resources/scss/_feux_') ||
      path.startsWith('tests/js/feux-') ||
      path.startsWith('docs/FEUX_P03D_'), `Fora do escopo: ${path}`);
  }
});
