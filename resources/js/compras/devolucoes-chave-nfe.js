/** UX apenas: a regra final de NF-e e duplicidade é sempre Laravel. */
export function somenteDigitosChave(valor) {
    return String(valor ?? '').replace(/\D/g, '').slice(0, 44);
}
export function estadoChaveDevolucao(valor) {
    const texto = String(valor ?? '');
    const n = somenteDigitosChave(texto).length;
    if (!texto.length) return { mensagem: 'Opcional. Se informada, use os 44 dígitos da chave NF-e.', invalida: false };
    if (n !== 44 || /\D/.test(texto)) return { mensagem: `Chave incompleta: ${Math.min(n,44)} de 44 dígitos.`, invalida: true };
    return { mensagem: 'Chave com 44 dígitos. A validação definitiva ocorre ao salvar.', invalida: false };
}
export function inicializarChaveDevolucao(form) {
    const input = form?.querySelector('input[name="chave_nfe"]');
    if (!input) return false;
    const status = document.createElement('p');
    status.id = 'feux-chave-devolucao-ajuda';
    status.className = 'form-text';
    status.setAttribute('role', 'status');
    status.setAttribute('aria-live', 'polite');
    input.insertAdjacentElement('afterend', status);
    const anterior = input.getAttribute('aria-describedby');
    input.setAttribute('aria-describedby', [anterior, status.id].filter(Boolean).join(' '));
    function exibir() {
        const estado = estadoChaveDevolucao(input.value);
        status.textContent = estado.mensagem;
        status.classList.toggle('text-danger', estado.invalida);
        if (estado.invalida) input.setAttribute('aria-invalid', 'true');
        else input.removeAttribute('aria-invalid');
    }
    input.addEventListener('input', () => {
        const filtrado = somenteDigitosChave(input.value);
        if (input.value !== filtrado) input.value = filtrado;
        exibir();
    });
    // Não altera `pattern`, `required`, submit, erros do Laravel ou valor antigo retornado pelo servidor.
    exibir();
    return true;
}
