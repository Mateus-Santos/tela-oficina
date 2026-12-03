// Projeção de interface, não regra financeira: Laravel permanece autoridade.
export function centavos(valor) {
  const texto = String(valor ?? '');
  if (!/^\d{1,10}(?:\.\d{1,2})?$/.test(texto)) return NaN;
  const [inteiro, decimal = ''] = texto.split('.');
  const numero = Number(inteiro) * 100 + Number(decimal.padEnd(2, '0'));
  return Number.isSafeInteger(numero) ? numero : NaN;
}
export function dinheiro(v) {
  return Number.isSafeInteger(v) ? (v / 100).toLocaleString('pt-BR', {style:'currency',currency:'BRL'}) : 'Valor inválido';
}
export function totalCronograma(parcelas, novas) {
  return [...parcelas.filter(p => !p.remover), ...novas]
    .reduce((s, p) => s + centavos(p.valor), 0);
}
export function podeArquivar(parcela) {
  return !parcela.tem_historico && centavos(parcela.liquidado) === 0;
}
function dataValida(iso, dataMinima) {
  if (!/^\d{4}-\d{2}-\d{2}$/.test(String(iso))) return false;
  const dt = new Date(iso + 'T00:00:00Z');
  return !Number.isNaN(dt.getTime()) && dt.toISOString().slice(0, 10) === iso && iso >= dataMinima;
}
export function valoresCronogramaValidos(parcelas, novas, dataMinima, total) {
  const ativas = [...parcelas.filter(p => !p.remover), ...novas];
  if (ativas.length < 1 || ativas.length > 120 || totalCronograma(parcelas, novas) !== total) return false;
  if (parcelas.some(p => p.remover && !podeArquivar(p))) return false;
  if (parcelas.some(p => !p.remover && !(Number.isSafeInteger(centavos(p.valor)) && centavos(p.valor) >= centavos(p.liquidado) && dataValida(p.data_vencimento, dataMinima)))) return false;
  if (novas.some(p => !(Number.isSafeInteger(centavos(p.valor)) && centavos(p.valor) > 0 && dataValida(p.data_vencimento, dataMinima)))) return false;
  return true;
}
