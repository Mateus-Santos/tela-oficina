const rotas=["        Route::patch('financeiro/socios/{socio}/contas/{conta}/valor', [FinanceiroSociosController::class, 'reajustarValor'])->name('socios-financeiro.contas.valor.update');", "        Route::patch('financeiro/socios/{socio}/contas/{conta}/reprogramacao', [FinanceiroSociosController::class, 'reprogramarParcelas'])->name('socios-financeiro.contas.reprogramar');", "        Route::patch('financeiro/socios/{socio}/receber/{recebivel}/valor', [FinanceiroSociosReceberController::class, 'reajustarValor'])->name('socios-financeiro.receber.valor.update');", "        Route::patch('financeiro/socios/{socio}/receber/{recebivel}/reprogramacao', [FinanceiroSociosReceberController::class, 'reprogramarParcelas'])->name('socios-financeiro.receber.reprogramar');"];
const ancoras=["        Route::patch('financeiro/socios/{socio}/contas/{conta}/parcelas', [FinanceiroSociosController::class, 'atualizarParcelas'])->name('socios-financeiro.contas.parcelas.update');", "        Route::get('financeiro/socios/{socio}/receber/{recebivel}', [FinanceiroSociosReceberController::class, 'show'])->name('socios-financeiro.receber.show');"];
export function semRotasSociosS01S02(texto) {
  for (const linha of rotas) {
    if(texto.split('\n'+linha).length !== 2) throw new Error('Rota financeira ausente ou duplicada');
    texto=texto.replace('\n'+linha,'');
  }
  return texto;
}
export function rotasComSociosS02(texto) {
  for (let i=0;i<2;i++) {
    if(texto.split(ancoras[i]).length!==2) throw new Error('Ancora historica alterada');
    texto=texto.replace(ancoras[i],ancoras[i]+'\n'+rotas.slice(i*2,i*2+2).join('\n'));
  }
  return texto;
}
