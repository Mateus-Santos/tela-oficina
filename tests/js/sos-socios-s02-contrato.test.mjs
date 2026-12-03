import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
const f=p=>readFileSync(p,'utf8');
const routes=f('routes/web.php');
const action=f('app/Actions/FinanceiroSocios/ReprogramarParcelasSocio.php');
const migration=f('database/migrations/2026_12_02_150000_socios_s02_reprogramacao_segura.php');
const helper=f('tests/js/helpers/feux-p02f-reconciliacao-rotas.mjs');
test('S02 rotas administrativas independentes com FormRequests validados',()=>{
  assert.match(routes,/socios-financeiro\.contas\.reprogramar/);
  assert.match(routes,/socios-financeiro\.receber\.reprogramar/);
  for (const p of ['FinanceiroSociosController.php','FinanceiroSociosReceberController.php']) {
    let c=f(`app/Http/Controllers/${p}`);
    assert.match(c,/ReprogramarParcelasSocio/);
    assert.match(c,/function reprogramarParcelas/);
    assert.match(c,/parcelas\.\*\.id/);
    assert.match(c,/novas_parcelas\.\*\.valor/);
  }
});
test('S02 nunca deleta parcela, protege valores e preserva rastreabilidade',()=>{
  assert.match(action,/lockForUpdate\(\)/);
  assert.match(action,/historicoPorId\[\$id\]/);
  assert.match(action,/\$novoValor < \$liquidadoPorId\[\$id\]/);
  assert.match(action,/\$totalNovo !== \$totalConta/);
  assert.match(action,/arquivada_em/);
  assert.match(action,/parcelas_socios_reprogramacoes/);
  assert.doesNotMatch(action,/->delete\(/);
  assert.match(migration,/Rollback S02 bloqueado/);
});
test('S02 modelos e payment Actions nunca aceitam parcelas arquivadas',()=>{
  for(const p of ['app/Models/ContaPagarSocio.php','app/Models/ContaReceberSocio.php',
     'app/Actions/FinanceiroSocios/RegistrarPagamentoSocio.php',
     'app/Actions/FinanceiroSocios/RegistrarRecebimentoSocio.php']) {
    assert.match(f(p),/whereNull\('arquivada_em'\)/,p);
  }
  assert.match(f('app/Actions/FinanceiroSocios/AtualizarParcelasContaPagarSocio.php'),/whereNull\('arquivada_em'\)/);
  assert.match(helper,/rotasComSociosS02/);
});
test('S02 preserva P03G e publica contratos de reprogramacao',()=>{
  const partial=f('resources/views/financeiro/socios/_reprogramacao.blade.php');
  const js=f('public/js/sos-socios-s02.js');
  assert.match(partial,/data-s02-form/);
  assert.match(js,/DOMContentLoaded/);
  assert.doesNotMatch(js,/fetch\(|axios\.|location\.reload\(/);
  for (const p of ['resources/views/financeiro/socios/conta.blade.php','resources/views/financeiro/socios/receber-show.blade.php']) {
    assert.match(f(p),/data-feux-socios=/);
  }
});
