/** Remove EXCLUSIVAMENTE as extensões de apresentação P04 ao verificar snapshots P02. */
export function normalizarShowP04(view) {
    const block = "{{-- D01A: devolucoes com rastreabilidade, sem emissao fiscal ou conciliacao financeira --}}\n@include('compra.devolucoes.resumo')\n";
    const fim = "\n" + block + "\n</div>\n\n@include('compra.show._modal_aprovacao')";
    const antiga = "\n</div>\n\n@include('compra.show._modal_aprovacao')";
    if (view.split(block).length !== 2 || !view.includes(fim)) throw new Error('P04: posição de devoluções inesperada');
    let resultado = view.replace(fim, antiga);
    const anchor = "\n@if (auth()->user()?->isAdmin())";
    if (resultado.split(anchor).length !== 2) throw new Error('P04: âncora histórica inesperada');
    resultado = resultado.replace(anchor, "\n" + block + anchor);
    return resultado;
}

export function normalizarShowMainP04(view) {
    const alteracoes = [
        "import prepararFrontendP04 from './p04-operacoes-mobile.js';\n",
        "    let complementoP04;\n",
        "        complementoP04 = prepararFrontendP04(root);\n        dados.nativeActions = complementoP04.actions;\n",
        "        complementoP04.ativarMobile();\n",
        "        try { complementoP04?.cleanup(); } catch { /* fallback nativo */ }\n",
    ];
    for (const bloco of alteracoes) {
        if (view.split(bloco).length !== 2) throw new Error('P04: extensão do mount inesperada');
        view = view.replace(bloco, '');
    }
    return view;
}
