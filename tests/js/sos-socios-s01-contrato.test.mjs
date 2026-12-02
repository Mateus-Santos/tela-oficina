import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
const read=p=>readFileSync(p,'utf8');
const routes=read('routes/web.php');
const action=read('app/Actions/FinanceiroSocios/ReajustarValorTotalSocio.php');
const migration=read('database/migrations/2026_12_02_140000_create_contas_socios_renegociacoes_table.php');
test('S01 rotas protegidas e nomes de operações independentes',()=>{
  assert.match(routes,/socios-financeiro\.contas\.valor\.update/);
  assert.match(routes,/socios-financeiro\.receber\.valor\.update/);
  assert.match(routes,/FinanceiroSociosController::class, 'reajustarValor'/);
  assert.match(routes,/FinanceiroSociosReceberController::class, 'reajustarValor'/);
});
test('S01 auditabilidade e limite por liquidacao',()=>{
  assert.match(action,/lockForUpdate\(\)/);
  assert.match(action,/novoTotal < \$totalLiquidado/);
  assert.match(action,/\$valor < \$linha\['_liquidado'\]/);
  assert.match(action,/contas_socios_renegociacoes/);
  assert.match(action,/whereNull\('estornado_em'\)|pagamentosAtivos/);
  assert.doesNotMatch(action,/->delete\(/);
  assert.match(migration,/parcelas_antes_depois/);
  assert.match(migration,/Rollback bloqueado/);
});
test('S01 preserva o design P03G e fornece rotas para o frontend',()=>{
  for (const path of ['resources/views/financeiro/socios/conta.blade.php','resources/views/financeiro/socios/receber-show.blade.php']) {
    assert.match(read(path),/data-feux-socios=/);
    assert.doesNotMatch(read(path),/SOS-BACKEND-S01-START/);
  }
});
