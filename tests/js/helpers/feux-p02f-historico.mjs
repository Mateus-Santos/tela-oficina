// P02F: compatibilidade dos gates historicos com correcoes exclusivamente visuais auditadas.
// Falha fechado se o bloco historico nao for exatamente o duplicado esperado.
export function removerDuplicacaoD04(source) {
  const inicio = '@php\n    $d04ValorLiquido = app(';
  const primeiro = source.indexOf(inicio);
  const segundo = source.indexOf(inicio, primeiro + inicio.length);
  if (primeiro < 0 || segundo < 0) throw new Error('Blocos D04 historicos ausentes');
  const duplicado = source.slice(primeiro, segundo);
  if (!source.startsWith(duplicado, segundo)) throw new Error('Blocos D04 historicos divergentes');
  if (source.indexOf(inicio, segundo + inicio.length) !== -1) throw new Error('Mais de dois blocos D04');
  return source.slice(0, segundo) + source.slice(segundo + duplicado.length);
}

export function removerProjecaoAvisosHistorica(source) {
  const bloco = `        alerts: Array.from(root.querySelectorAll(':scope > .alert')).slice(0, 3)
            .map(el => ({label: text(el), danger: el.classList.contains('alert-danger')}))
            .filter(el => el.label),
`;
  if (source.split(bloco).length !== 2) throw new Error('Projecao de avisos P02B historica divergente');
  return source.replace(bloco, '');
}
