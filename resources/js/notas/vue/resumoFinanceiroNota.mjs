// Resumo exclusivamente para APRESENTACAO. As Actions Laravel permanecem
// autoridade de valores gravados, validacao, faturamento e financeiro.
import { PRODUTO, OS } from './descontoGeralNota.mjs';

const centavos = valor => Math.round((Number(valor) + Number.EPSILON) * 100);

export function percentualAplicado(bruto, desconto) {
    const b = centavos(bruto), d = centavos(desconto);
    if (!Number.isSafeInteger(b) || !Number.isSafeInteger(d) || b <= 0) return 0;
    return Math.round(d * 10000 / b) / 100;
}

export function resumoFinanceiroNota(itens = []) {
    const grupos = {
        pecas: { bruto: 0, desconto: 0, quantidade: 0 },
        servicos: { bruto: 0, desconto: 0, quantidade: 0 },
    };
    for (const item of Array.isArray(itens) ? itens : []) {
        const grupo = item?.itemable_type === PRODUTO ? grupos.pecas
            : item?.itemable_type === OS ? grupos.servicos : null;
        if (!grupo) continue;
        // Enquanto o usuario digita, entradas temporariamente invalidas nao
        // podem quebrar a tela. A validacao de gravacao segue no Laravel.
        const q = Number(item.quantidade), unit = Number(item.valor_unitario),
            desconto = Number(item.desconto || 0);
        if (!Number.isSafeInteger(q) || q < 1 || !Number.isFinite(unit) || unit < 0 ||
            !Number.isFinite(desconto) || desconto < 0) continue;
        const b = centavos(q * unit), d = centavos(desconto);
        if (!Number.isSafeInteger(b) || !Number.isSafeInteger(d)) continue;
        grupo.bruto += b;
        grupo.desconto += d;
        grupo.quantidade++;
    }
    const moeda = grupo => ({
        bruto: grupo.bruto / 100,
        desconto: grupo.desconto / 100,
        liquido: (grupo.bruto - grupo.desconto) / 100,
        percentual: grupo.bruto ? Math.round(grupo.desconto * 10000 / grupo.bruto) / 100 : 0,
        quantidade: grupo.quantidade,
    });
    const total = {
        bruto: grupos.pecas.bruto + grupos.servicos.bruto,
        desconto: grupos.pecas.desconto + grupos.servicos.desconto,
        quantidade: grupos.pecas.quantidade + grupos.servicos.quantidade,
    };
    return { pecas: moeda(grupos.pecas), servicos: moeda(grupos.servicos), total: moeda(total) };
}
