/**
 * P04 — aperfeiçoamento progressivo da compra.
 * Nenhum endpoint, formulário ou política de autorização é criado aqui.
 * Ações enviam o FORMULÁRIO ORIGINAL através do atributo HTML `form`.
 */
const opcao = [
    { chave: 'start', texto: 'Iniciar conferência' },
    { chave: 'cancel', texto: 'Cancelar' },
    { chave: 'reverse', texto: 'Estornar e cancelar' },
];

function texto(node) {
    return (node?.textContent ?? '').replace(/\s+/g, ' ').trim().toLocaleLowerCase('pt-BR');
}

export function identificarAcoesNativas(card, origin, idsReservados = () => false) {
    const actions = { start: '', cancel: '', reverse: '' };
    const changes = [];
    if (!card || !origin) return { actions, changes };
    const forms = Array.from(card.querySelectorAll('form[action]'));
    const usados = new Set();
    for (const item of opcao) {
        const form = forms.find(f => {
            const botao = f.querySelector('button[type="submit"]');
            if (!botao || botao.disabled || texto(botao) !== item.texto.toLocaleLowerCase('pt-BR')) return false;
            if (String(f.getAttribute('method') || '').toUpperCase() !== 'POST') return false;
            if (!f.querySelector('input[name="_token"]')) return false;
            // Não substitui a confirmação nativa e não apresenta ações sem confirmação.
            if (!/\bconfirm\s*\(/.test(f.getAttribute('onsubmit') || '')) return false;
            try {
                const endereco = new URL(f.getAttribute('action'), origin);
                return endereco.origin === origin && /^https?:$/.test(endereco.protocol);
            } catch { return false; }
        });
        if (!form) continue;
        let id = form.id;
        if (!id) {
            id = `sos-cd-native-action-${item.chave}`;
            if (idsReservados(id)) continue;
            form.id = id;
            changes.push({ node: form, id });
        }
        if (usados.has(id)) continue;
        usados.add(id);
        actions[item.chave] = id;
    }
    return { actions, changes };
}

/** Os controles de formulário ficam no próprio <tr>; somente a apresentação muda. */
export function iniciarCardsMobile(root) {
    const anchor = root.querySelector('#feux-compra-g14-itens');
    const card = anchor?.nextElementSibling;
    const table = card?.querySelector('table');
    if (!table) return () => {};
    const rows = Array.from(table.querySelectorAll('tbody tr'));
    if (!rows.length || rows.some(row => !row.querySelector('td'))) return () => {};
    const buttons = [];
    const expandedOnError = !!root.querySelector('.alert-danger, .is-invalid');
    const hint = document.createElement('p');
    hint.className = 'sos-cd__mobile-hint';
    hint.textContent = 'No celular, expanda cada produto para consultar ou preencher todos os campos da conferência.';
    const wrapper = table.closest('.table-responsive');
    if (!wrapper) return () => {};
    wrapper.insertAdjacentElement('beforebegin', hint);
    rows.forEach(row => {
        const td = row.querySelector('td');
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'sos-cd__item-toggle';
        button.dataset.feuxItemToggle = '';
        button.textContent = 'Detalhes e conferência';
        button.setAttribute('aria-expanded', expandedOnError ? 'true' : 'false');
        row.classList.toggle('sos-cd__item-row-open', expandedOnError);
        td.appendChild(button);
        buttons.push(button);
    });
    const onClick = event => {
        const button = event.target.closest?.('[data-feux-item-toggle]');
        if (!button || !table.contains(button)) return;
        const row = button.closest('tr');
        if (!row || !table.contains(row)) return;
        const open = button.getAttribute('aria-expanded') !== 'true';
        row.classList.toggle('sos-cd__item-row-open', open);
        button.setAttribute('aria-expanded', String(open));
        button.textContent = open ? 'Recolher detalhes' : 'Detalhes e conferência';
    };
    // Se o formulário nativo detectar um required inválido, abra o card antes
    // de o navegador tentar focar o campo. Não muda as regras de validação.
    const form = table.closest('form[data-feux-conferencia-v3]');
    const onInvalid = event => {
        if (!window.matchMedia?.('(max-width: 768px)').matches) return;
        const row = event.target.closest?.('tr');
        if (!row || !table.contains(row)) return;
        const button = row.querySelector('[data-feux-item-toggle]');
        if (!button) return;
        row.classList.add('sos-cd__item-row-open');
        button.setAttribute('aria-expanded', 'true');
        button.textContent = 'Recolher detalhes';
    };
    table.addEventListener('click', onClick);
    form?.addEventListener('invalid', onInvalid, true);
    root.classList.add('sos-cd-mobile-ready');
    return () => {
        root.classList.remove('sos-cd-mobile-ready');
        table.removeEventListener('click', onClick);
        form?.removeEventListener('invalid', onInvalid, true);
        buttons.forEach(button => button.remove());
        hint.remove();
        rows.forEach(row => row.classList.remove('sos-cd__item-row-open'));
    };
}

export default function prepararFrontendP04(root) {
    const anchor = root.querySelector('#feux-compra-g14-acoes');
    const card = anchor?.nextElementSibling;
    const { actions, changes } = identificarAcoesNativas(card,
        window.location.origin, id => !!document.getElementById(id));
    let limparMobile = () => {};
    return {
        actions,
        ativarMobile() { limparMobile = iniciarCardsMobile(root); },
        cleanup() {
            limparMobile();
            changes.forEach(({ node, id }) => { if (node.id === id) node.removeAttribute('id'); });
        },
    };
}
