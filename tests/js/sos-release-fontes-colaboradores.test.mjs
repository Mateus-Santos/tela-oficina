import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
const read = p => readFileSync(p, 'utf8');

test('Release: folha de estilo versionada fica depois do Vite e do CSS da pagina', () => {
  const layout = read('resources/views/layouts/layout.blade.php');
  const a = layout.indexOf("@stack('p04-css-pagina')");
  const b = layout.indexOf('feux-formularios-colaboradores-20261202.css');
  assert.ok(a >= 0 && b > a);
  assert.equal(layout.match(/feux-formularios-colaboradores-20261202\.css/g)?.length,1);
});
test('Release: design corrige labels claros e destaque do atalho de recebiveis', () => {
  const s = read('public/css/feux-formularios-colaboradores-20261202.css');
  for (const token of [
    '.cadastro.feux-moderno .campos label',
    '#243449 !important',
    '.sos-socios__quicknav-link--primary',
    ':focus-visible',
    '@media (max-width: 767px)',
  ]) assert.ok(s.includes(token),token);
  assert.doesNotMatch(s, /(?:^|\n)\s*(?:body|html)\s*\{/m);
});
test('Release: colaborador gerencia vinculo e conta independentemente', () => {
  const s = read('resources/views/colaborador/listarcolaborador.blade.php');
  for (const r of ['colaboradores.edit','colaboradores.destroy','users.edit','users.destroy']) {
    assert.ok(s.includes("'"+r+"'"),r);
  }
  assert.match(s, /@if \(! auth\(\)->user\(\)->is\(\$colaborador->user\)\)/);
  assert.match(s, /@csrf/);
  assert.match(s, /@method\('DELETE'\)/);
  assert.match(s, /Editar conta/);
  assert.match(s, /Excluir conta/);
  assert.match(s, /Remover v[ií]nculo/);
  assert.match(s, /onsubmit="return confirm/);
  const ed = read('resources/views/colaborador/editarcolaborador.blade.php');
  assert.match(ed, /FEUX_COLABORADOR_CONTA_ACESSO_V1/);
  assert.match(ed, /users.edit/);
});
test('Release: migrations de producao S01/S02 estritamente permitidas', () => {
  const s=read('scripts/production/verificar_migrations_release.php');
  for(const v of [
    '2026_11_28_180000_add_seguranca_to_anexos',
    '2026_12_02_140000_create_contas_socios_renegociacoes_table',
    '2026_12_02_150000_socios_s02_reprogramacao_segura',
    "array_diff($pending, $allowed)",
    "hasTable('contas_socios_renegociacoes')",
    "hasTable('parcelas_socios_reprogramacoes')",
  ]) assert.ok(s.includes(v),v);
  assert.match(s,/BLOQUEADO: migrations pendentes fora da allowlist/);
});
test('Release: frontend PR173 e P05 presentes no candidato', () => {
  const conta=read('resources/views/financeiro/socios/conta.blade.php');
  const receber=read('resources/views/financeiro/socios/receber-show.blade.php');
  for (const s of [conta, receber]) {
    assert.match(s, /_s01s02_workspace/);
    assert.match(s, /socios-parcelas\.js/);
  }
  assert.match(read('resources/js/notas/vue/NotasApp.vue'), /resumoFinanceiroNota/);
});
