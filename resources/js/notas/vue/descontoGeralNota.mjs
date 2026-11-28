// Paridade com descontos gerais do formulario legado: distribui no payload
// de itens; backend StoreNotaRequest/Actions continuam sendo autoridade.
export const PRODUTO = 'App\\Models\\Produto';
export const OS = 'App\\Models\\OrdemServico';
const cents = n => Math.round((Number(n) + Number.EPSILON) * 100);
function type(t) {
  if (t === 'produto') return PRODUTO;
  if (t === 'os') return OS;
  throw new Error('Categoria invalida.');
}
function linhaBruta(item) {
  const q = Number(item.quantidade), preco = Number(item.valor_unitario);
  if (!Number.isSafeInteger(q) || q < 1 || !Number.isFinite(preco) || preco < 0)
    throw new Error('Corrija a quantidade e o valor unitario antes de aplicar descontos.');
  const bruto = cents(q * preco);
  if (!Number.isSafeInteger(bruto) || bruto < 0) throw new Error('Valor de item fora do limite permitido.');
  return bruto;
}
export function resumoCategoria(itens, categoria) {
  const alvo = type(categoria);
  const elegiveis = itens.filter(i => i.itemable_type === alvo);
  // O operador pode estar editando um campo: o resumo nao deve interromper
  // a renderizacao. A acao de aplicar continua exigindo numeros validos.
  const brutoCentavos = elegiveis.reduce((sum,i) => {
    const q=Number(i.quantidade), preco=Number(i.valor_unitario);
    return sum + (Number.isSafeInteger(q) && q>=1 && Number.isFinite(preco) && preco>=0 ? cents(q*preco) : 0);
  },0);
  const descontosCentavos = elegiveis.reduce((sum,i) => {
    const d=Number(i.desconto||0);
    return sum + (Number.isFinite(d) && d>=0 ? cents(d) : 0);
  },0);
  return {quantidade:elegiveis.length, bruto:brutoCentavos / 100, descontos:descontosCentavos / 100};
}
export function distribuirDescontoCategoria(itens, categoria, modo, valor) {
  const alvo=type(categoria);
  if (modo !== 'valor' && modo !== 'percentual') throw new Error('Modo de desconto invalido.');
  const n = Number(valor);
  if (!Number.isFinite(n) || n < 0) throw new Error('Informe um desconto valido, maior ou igual a zero.');
  const linhas=itens.map((item,index) => item.itemable_type===alvo
    ? {index, bruto:linhaBruta(item)} : null).filter(Boolean);
  if (!linhas.length) throw new Error('Adicione itens desta categoria antes de aplicar desconto.');
  const bruto=linhas.reduce((sum,x) => sum + x.bruto,0);
  if (!Number.isSafeInteger(bruto)) throw new Error('Subtotal fora do limite permitido.');
  const desconto = Math.min(bruto, modo==='valor' ? cents(n) : Math.round(bruto * Math.min(100,n)/100));
  if (!Number.isSafeInteger(desconto) || desconto < 0) throw new Error('Desconto fora do limite permitido.');
  // Distribuicao pelo maior resto garante que R$ 50,00 continuem R$ 50,00,
  // sem arredondamento duplicado do percentual como no bug historico do legado.
  let restam=desconto;
  const partes=linhas.map(x => {
    const exato=bruto ? desconto*x.bruto/bruto : 0;
    const base=Math.min(x.bruto,Math.floor(exato));
    restam -= base;
    return {...x, valor:base, fracao:exato-base};
  });
  partes.sort((a,b) => b.fracao-a.fracao || a.index-b.index);
  for (const x of partes) {
    if (!restam) break;
    if (x.valor < x.bruto) {x.valor++;restam--;}
  }
  if (restam !== 0) throw new Error('Nao foi possivel distribuir o desconto com precisao.');
  const porIndice=new Map(partes.map(x => [x.index,x.valor/100]));
  return itens.map((item,index) => porIndice.has(index)
    ? {...item, desconto:porIndice.get(index)} : item);
}
