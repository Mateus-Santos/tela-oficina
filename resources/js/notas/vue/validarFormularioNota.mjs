// Validacao imediata de interface, sem substituir as Requests e Actions Laravel.
export const PRODUTO = 'App\\Models\\Produto';
export const ORDEM = 'App\\Models\\OrdemServico';
const optional = x => x === null || x === undefined || x === '';
const inteiroPositivo = x => !optional(x) && Number.isSafeInteger(Number(x)) && Number(x) > 0;
const inteiroNaoNegativo = x => Number.isSafeInteger(Number(x)) && Number(x) >= 0;
function moedaCentavos(x) {
  if (optional(x)) return null;
  const n = Number(x);
  if (!Number.isFinite(n) || n < 0) return null;
  const raw = n * 100, cents = Math.round(raw);
  if (!Number.isSafeInteger(cents) || Math.abs(raw - cents) > 1e-6) return null;
  return cents;
}
export function validarFormularioNota(form) {
  if (!form || typeof form !== 'object') return 'Dados de atendimento invalidos.';
  for (const campo of ['km','km_proxima_troca_oleo']) {
    if (!optional(form[campo]) && !inteiroNaoNegativo(form[campo]))
      return 'Quilometragem deve ser um numero inteiro nao negativo.';
  }
  if (!optional(form.cliente_id) && !inteiroPositivo(form.cliente_id))
    return 'Selecione um cliente valido.';
  if (!optional(form.veiculo_cliente_id) && (!inteiroPositivo(form.veiculo_cliente_id) || !inteiroPositivo(form.cliente_id)))
    return 'Selecione um cliente valido antes do veiculo.';
  if (!Array.isArray(form.itens) || form.itens.length === 0)
    return 'Adicione ao menos um item.';
  const vistos = new Set();
  for (const [index, item] of form.itens.entries()) {
    const linha = index + 1;
    if (!item || ![PRODUTO, ORDEM].includes(item.itemable_type))
      return `Tipo do item ${linha} invalido.`;
    const id = Number(item.itemable_id);
    if (!Number.isSafeInteger(id) || id === 0 || (item.itemable_type === PRODUTO && id < 0))
      return `Vinculo do item ${linha} invalido.`;
    if (id < 0 && (item.itemable_type !== ORDEM || !inteiroPositivo(item.os_nova_setor_servico_id)))
      return `Selecione o setor da nova O.S. do item ${linha}.`;
    const chave = `${item.itemable_type}:${id}`;
    if (vistos.has(chave)) return `Item ${linha} incluido mais de uma vez.`;
    vistos.add(chave);
    if (typeof item.descricao !== 'string' || !item.descricao.trim() || item.descricao.trim().length > 250)
      return `Informe uma descricao valida para o item ${linha} (ate 250 caracteres).`;
    if (!inteiroPositivo(item.quantidade))
      return `Informe uma quantidade inteira e positiva no item ${linha}.`;
    const unitario = moedaCentavos(item.valor_unitario);
    const desconto = moedaCentavos(optional(item.desconto) ? 0 : item.desconto);
    if (unitario === null || desconto === null)
      return `Preco e desconto do item ${linha} devem ser valores monetarios validos (centavos).`;
    const bruto = unitario * Number(item.quantidade);
    if (!Number.isSafeInteger(bruto) || desconto > bruto)
      return `Desconto do item ${linha} excede o subtotal ou o valor e muito alto.`;
    if (!optional(item.garantia_dias) && !inteiroNaoNegativo(item.garantia_dias))
      return `Garantia do item ${linha} deve ser em dias inteiros nao negativos.`;
  }
  return '';
}
