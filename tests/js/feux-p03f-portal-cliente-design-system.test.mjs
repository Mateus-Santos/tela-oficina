import {fonteAntesS04A} from './helpers/sos-compras-s04a-historico.mjs';
import {semRotasSociosS01S02} from './helpers/sos-socios-s01s02-rotas-historicas.mjs';
import test from 'node:test';
import assert from 'node:assert/strict';
import {fonteAntesP05} from './helpers/sos-notas-p05-historico.mjs';
import {readFileSync} from 'node:fs';
import {execFileSync} from 'node:child_process';

const f = name => readFileSync(name, 'utf8');
// Antes do commit, HEAD é P03E. Depois, comparar sempre com o pai do lote P03F.
const p03fCommit=execFileSync('git',['log','-1','--format=%H','HEAD','--','docs/FEUX_P03F_PORTAL_CLIENTE_DESIGN_SYSTEM.md'],{encoding:'utf8'}).trim();
const baseRef=/^[a-f0-9]{40}$/.test(p03fCommit)?`${p03fCommit}^`:'HEAD';
const base = name => execFileSync('git', ['show', `${baseRef}:${name}`], {encoding:'utf8'});
const pages = {
  painel: 'resources/views/portal-cliente/painel/index.blade.php',
  produtos: 'resources/views/portal-cliente/produtos/index.blade.php',
  veiculos: 'resources/views/portal-cliente/veiculos/index.blade.php',
  enderecos: 'resources/views/portal-cliente/enderecos/index.blade.php',
  'endereco-form': 'resources/views/portal-cliente/enderecos/form.blade.php',
  solicitacoes: 'resources/views/portal-cliente/solicitacoes/index.blade.php',
  'solicitacao-show': 'resources/views/portal-cliente/solicitacoes/show.blade.php',
};
const signature = s => ({
  routes: [...s.matchAll(/route\(\s*'([^']+)'/g)].map(x=>x[1]).sort(),
  fields: [...s.matchAll(/\bname="([^"]+)"/g)].map(x=>x[1]).sort(),
  forms: [...s.matchAll(/<form\b[^>]*>/gs)].map(x=>x[0].replace(/\s+/g, ' ')).sort(),
  directives: [...s.matchAll(/@(?:csrf|method|error|foreach|endforeach|if|endif|else|endforelse|forelse|selected)\b/g)].map(x=>x[0]).sort(),
  counts: Object.fromEntries(['<button','type="submit"','@csrf','@method(','<form','</form>'].map(k=>[k,s.split(k).length-1])),
});

test('P03F redesenha sete telas, com navegação compartilhada e classes exclusivas', () => {
  for(const [name,path] of Object.entries(pages)) {
    const content = f(path);
    assert.match(content,/sos-ds-portal sos-ds-portal--(?:painel|produtos|veiculos|enderecos|form|solicitacoes|detail)/,path);
    const active = name.startsWith('endereco')?'enderecos':name.startsWith('solicitac')?'solicitacoes':name;
    assert.ok(content.includes(`<x-portal-cliente-nav active="${active}" />`),name);
  }
});

test('P03F preserva URLs, GET/POST, nomes, CSRF, diretivas e botoes preexistentes',()=>{
  for (const path of Object.values(pages)) {
    assert.deepEqual(signature(f(path)),signature(base(path)),path);
  }
});

test('P03F mantem permissão de cliente e autorização Laravel para Solicitações no componente',()=>{
  const nav = f('resources/views/components/portal-cliente-nav.blade.php');
  assert.match(nav, /auth\(\)->user\(\)\?->isCliente\(\)/);
  assert.match(nav,/LiberacaoPortalCliente::class/);
  assert.match(nav,/permitido\(auth\(\)->user\(\), 'solicitacoes'\)/);
  assert.match(nav,/@if\(\$active === \$item\[0\]\) aria-current="page" @endif/);
  assert.match(nav,/@if\(\$active === 'solicitacoes'\) aria-current="page" @endif/);
  for(const route of ['cliente.area.index','cliente.produtos.index','cliente.veiculos.index','cliente.enderecos.index','cliente.notas.index','cliente.os.index','cliente.solicitacoes.index'])
    assert.ok(nav.includes(route),route);
  assert.doesNotMatch(nav, /<form|fetch\(|axios|\$cliente->|\$nota->/);
});

test('P03F indicadores usam somente totals existentes dos paginators, sem dados financeiros',()=>{
  const source = ['produtos','veiculos','enderecos','solicitacoes'];
  for(const name of source){
    const content=f(pages[name]);
    const variable={produtos:'produtos',veiculos:'veiculosclientes',enderecos:'enderecos',solicitacoes:'solicitacoes'}[name];
    assert.ok(content.includes(`$${variable}->total()`),name);
    assert.ok(content.includes(`$${variable}->links()`),name);
  }
  assert.match(f(pages.painel),/sos-ds-portal__tiles/);
  assert.match(f(pages['endereco-form']),/old\('cep', \$endereco\?->cep\)/);
  assert.doesNotMatch(f(pages.painel), /\$nota->|\$ordem->|\$conta->/);
});

test('P03F preserva dominios e telas protegidas sem modificacoes',()=>{
  for(const path of [
    'routes/web.php',
    'resources/js/notas/vue/NotasApp.vue',
    'resources/views/notas_item/vue/index.blade.php',
    'resources/views/portal-cliente/notas/index.blade.php',
    'resources/views/portal-cliente/ordens-servico/index.blade.php',
    'resources/views/compra/show.blade.php',
    'resources/js/compras/vue/ComprasDetailHub.vue',
    'resources/scss/_app.scss',
    'app/Http/Controllers/PortalCliente/EnderecosClienteController.php',
    'app/Http/Controllers/PortalCliente/SolicitacoesMarketingClienteController.php'
  ]) assert.equal(path === 'routes/web.php' ? semRotasSociosS01S02(f(path)) : fonteAntesP05(path, fonteAntesS04A(path, f(path))),base(path),path);
});

test('P03F CSS opt-in e referencia padrao compartilhado existente',()=>{
  const css=f('resources/scss/_feux_design_system_p03f.scss');
  const shared=f('resources/scss/_feux_ui_base_p00.scss');
  assert.match(css,/^main\.sos-ds-portal\s*\{/m);
  for(const token of ['--sos-ds-ink','--sos-ds-border','--sos-ds-focus','--sos-ui-font-body']) assert.ok(css.includes(token),token);
  for(const term of ['focus-visible','@media (max-width: 767.98px)','@media (max-width: 375px)','prefers-reduced-motion','scroll-snap-type','min-height: 2.75rem']) assert.ok(css.includes(term),term);
  assert.equal(shared.split("@use './_feux_design_system_p03f.scss';").length-1,1);
  assert.doesNotMatch(css, /^(?:body|html|\.container|\.card|\.btn)\s*\{/m);
  assert.doesNotMatch(css,/display\s*:\s*none|visibility\s*:\s*hidden|pointer-events\s*:\s*none/);
});

test('P03F documenta limites, compatibilidade e QA real',()=>{
  const doc=f('docs/FEUX_P03F_PORTAL_CLIENTE_DESIGN_SYSTEM.md');
  const qa=f('docs/FEUX_P03F_MATRIZ_QA_PORTAL_CLIENTE.md');
  for (const t of ['Blade','autorização','320','375','QA']) assert.ok(doc.includes(t)||qa.includes(t),t);
  assert.match(doc,/não modifica[^\n]*backend/i);
  assert.match(qa,/acesso indevido/i);
});
