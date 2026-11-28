// Busca dos cadastros oficiais: trata sessao, permissao e contrato JSON.
export async function interpretarOpcoesNota(resposta, tipo) {
  const destino = String(resposta?.url || '');
  let redirecionouLogin = false;
  try {
    redirecionouLogin = !!resposta?.redirected && /^\/login(?:\/|$)/.test(new URL(destino, 'https://local.invalid').pathname);
  } catch { redirecionouLogin = !!resposta?.redirected; }
  if (resposta?.status === 401 || resposta?.status === 419 || redirecionouLogin)
    throw new Error('Sessao expirada. Faca login novamente.');
  if (resposta?.status === 403) throw new Error('Sem permissao para consultar os cadastros.');
  if (!resposta?.ok) throw new Error(`Falha ao consultar ${tipo} (HTTP ${resposta?.status || 'desconhecido'}).`);
  if (!(resposta.headers?.get('content-type') || '').includes('json'))
    throw new Error('Resposta de consulta invalida. Verifique a sessao.');
  const body = await resposta.json().catch(() => {throw new Error('JSON invalido na consulta dos cadastros.');});
  if (!Array.isArray(body?.data)) throw new Error('Formato invalido nos resultados dos cadastros.');
  return body.data;
}
