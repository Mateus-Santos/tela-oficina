// Nao inventar acao de duplicacao: deriva da rota Laravel notas/{nota}/duplicar.
// Restringe a URL ao mesmo dominio e ao caminho oficial de uma Nota.
export function urlDuplicacaoNota(showLegado, id, origem) {
  const numero=Number(id);
  if (!Number.isSafeInteger(numero) || numero < 1 || !showLegado || !origem) return '';
  try {
    const base=new URL(origem);
    const url=new URL(showLegado,base);
    if (url.origin!==base.origin || url.username || url.password) return '';
    if (url.pathname !== `/notas/${numero}` && url.pathname !== `/notas/${numero}/`) return '';
    return `${url.origin}/notas/${numero}/duplicar`;
  } catch { return ''; }
}
