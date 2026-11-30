// G14 FEUX — somente resumo visual do formulario; nao calcula o valor da compra
// e nao altera payload, rota, submissao, validacao ou persistencia.
export function resumoVisualCompra(quantidade, textoTotal) {
    const n = Number.isInteger(quantidade) && quantidade >= 0 ? quantidade : 0;
    const total = String(textoTotal ?? '').replace(/\s+/g, ' ').trim();
    return {
        itens: `${n} ${n === 1 ? 'produto' : 'produtos'}`,
        total: total || 'A calcular',
    };
}

export default function inicializarFluxoG14() {
    const formulario = document.querySelector('.feux-compra.feux-compras-g14 #compra-form');
    if (!formulario) return;
    const areaItens = formulario.querySelector('#itens-container');
    const valorExistente = formulario.querySelector('#valor-total-exibicao');
    const qtd = formulario.querySelector('[data-feux-g14-qtd]');
    const total = formulario.querySelector('[data-feux-g14-total]');
    if (!areaItens || !qtd || !total) return;

    let frame = 0;
    function atualizar() {
        frame = 0;
        const dados = resumoVisualCompra(
            areaItens.querySelectorAll('.compra-item').length,
            valorExistente?.textContent,
        );
        if (qtd.textContent !== `Itens: ${dados.itens}`) qtd.textContent = `Itens: ${dados.itens}`;
        if (total.textContent !== `Valor: ${dados.total}`) total.textContent = `Valor: ${dados.total}`;
    }
    function agendar() {
        if (!frame) frame = window.requestAnimationFrame(atualizar);
    }
    const observer = new MutationObserver(agendar);
    observer.observe(areaItens, { childList: true, subtree: true });
    if (valorExistente) observer.observe(valorExistente, { childList: true, characterData: true, subtree: true });
    formulario.addEventListener('input', agendar, { passive: true });
    formulario.addEventListener('change', agendar, { passive: true });
    atualizar();
}
