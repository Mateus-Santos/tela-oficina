import test from 'node:test';
import assert from 'node:assert/strict';
import {fonteAntesP05} from './helpers/sos-notas-p05-historico.mjs';
import { readFileSync } from 'node:fs';
import { execFileSync } from 'node:child_process';
const path = 'resources/views/portal-cliente/notas/index.blade.php';
const file = p => readFileSync(p, 'utf8');
const prior = p => execFileSync('git', ['show', `${p === 'resources/js/notas/vue/NotasApp.vue' ? 'e4a31c87870d52f4a7409559ceae2c1bdd12ad14' : 'HEAD'}:${p}`], { encoding: 'utf8' });
const screen = file(path);
const previous = prior(path);
const routes = s => [...s.matchAll(/route\(\s*'([^']+)'/g)].map(x => x[1]).sort();
const fields = s => [...s.matchAll(/\bname="([^"\n]+)"/g)].map(x => x[1]).sort();
const count = (s, re) => [...s.matchAll(re)].length;

test('G28 portal: somente a tela Minhas notas, sem editar tela administrativa ou Kanban', () => {
    assert.match(screen, /data-feux-pn-g28/);
    assert.match(screen, /<h1 class="h2 fw-bold mt-2">Minhas notas<\/h1>/);
    for (const p of [
        'resources/views/notas_item/listar_notas_itens.blade.php',
        'resources/views/notas_item/vue/index.blade.php',
        'resources/js/notas/vue/NotasApp.vue',
        'resources/views/portal-cliente/notas/show.blade.php',
    ]) assert.equal(fonteAntesP05(p, file(p)), prior(p), p);
});

test('G28 consulta mantem um unico GET com filtro seguro por veiculo', () => {
    assert.deepEqual(routes(screen), routes(previous));
    assert.deepEqual(fields(screen), fields(previous));
    assert.equal(count(screen, /<form\b/g), count(previous, /<form\b/g));
    assert.match(screen, /<form method="GET" action="\{\{ route\('cliente\.notas\.index'\) \}\}" role="search">/);
    assert.match(screen, /name="veiculo" id="veiculo"/);
    assert.match(screen, /@selected\(\$veiculoSelecionado === \$veiculo->id\)/);
    assert.match(screen, /@error\('veiculo'\)/);
});

test('G28 preserva unico card por nota, destino oficial e paginacao', () => {
    assert.equal(count(screen, /@foreach \(\$notas as \$nota\)/g), 1);
    assert.equal(count(screen, /route\('cliente\.notas\.show', \$nota->id\)/g), 1);
    assert.match(screen, /class="row g-3 mb-4 feux-pn-g28__lista"/);
    assert.match(screen, /class="card border-0 shadow-sm h-100 feux-pn-g28__nota"/);
    assert.match(screen, /\$notas->links\(\)/);
    assert.match(screen, /Nenhuma nota encontrada\./);
});

test('G28 exibe apenas os dados permitidos de cada nota e aviso de privacidade', () => {
    for (const token of ["$nota->id", "$nota->status", "$nota->total", "$nota->created_at", '$nota->veiculosCliente'])
        assert.ok(screen.includes(token), token);
    assert.doesNotMatch(screen, /\$nota->(?:observacoes|custo|lucro|desconto|subtotal|forma_pagamento|pessoa|cpf)/);
    assert.doesNotMatch(screen, /route\('(?:notas\.destroy|notas\.edit|notas\.pdf|notas\.finalizar|recebimentos\.store)'/);
    assert.match(screen, /somente as notas vinculadas ao seu cadastro/);
});

test('G28 resumo usa total da paginacao filtrada sem novos calculos', () => {
    assert.match(screen, /number_format\(\$notas->total\(\), 0, ',', '\.'\)/);
    assert.match(screen, /\$veiculoSelecionado !== null/);
    assert.match(screen, /id="feux-pn-g28-resultados"/);
    assert.match(screen, /id="feux-pn-g28-filtros"/);
    assert.match(screen, /href="#feux-pn-g28-filtros"/);
    assert.match(screen, /href="#feux-pn-g28-resultados"/);
});

test('G28 nao altera controller ou servico que isolam dados por cliente e veiculo', () => {
    for (const p of ['app/Http/Controllers/PortalCliente/NotasClienteController.php', 'app/Services/PortalCliente/ConsultarNotasCliente.php'])
        assert.equal(file(p), prior(p));
    const ctrl = file('app/Http/Controllers/PortalCliente/NotasClienteController.php');
    const service = file('app/Services/PortalCliente/ConsultarNotasCliente.php');
    assert.match(ctrl, /->paginate\(12\)/);
    assert.match(ctrl, /->withQueryString\(\)/);
    assert.match(service, /->where\('cliente_id', \$clienteId\)/);
    assert.match(service, /whereHas\(/);
    assert.match(service, /'clientes\.id'/);
    assert.match(service, /whereNotIn\('notas\.id'/);
});

test('G28 CSS isolado somente no portal, com responsividade e foco', () => {
    const css = file('resources/scss/_feux_portal_notas_cliente_g28.scss');
    const app = file('resources/scss/_app.scss');
    assert.match(app, /@use '\.\/_feux_portal_notas_cliente_g28\.scss';/);
    assert.match(css, /main\.feux-pn-g28\[data-feux-pn-g28\]/);
    assert.match(css, /@media \(max-width: 575\.98px\)/);
    assert.match(css, /min-height: 2\.75rem/);
    assert.match(css, /:focus-visible/);
    assert.match(css, /prefers-reduced-motion/);
    assert.doesNotMatch(css, /^(?:table|body|html|\.container|\.card|\.btn)\s*\{/gm);
});

test('G28 mantem unico botao de consulta e sem dados internos', () => {
    assert.equal(count(screen, /Consultar nota/g), count(previous, /Consultar nota/g));
    assert.equal(count(screen, /\$nota->total/g), count(previous, /\$nota->total/g));
    assert.equal(count(screen, /@foreach \(\$veiculos as \$veiculo\)/g), 1);
    assert.match(screen, /id="veiculo" class="form-select"/);
    assert.match(screen, /cliente\.solicitacoes\.index/);
});

test('G28 documenta falta de escrita no banco, isolamento e QA real', () => {
    const doc = file('docs/FEUX_G28_PORTAL_NOTAS_CLIENTE_UX.md');
    assert.match(doc, /sem escrita no banco/i);
    assert.match(doc, /QA real/i);
    assert.match(doc, /G27/);
    assert.match(doc, /Kanban/);
});
