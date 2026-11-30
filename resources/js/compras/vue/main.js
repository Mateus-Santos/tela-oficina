import { createApp } from 'vue';
import ComprasWorkspace from './ComprasWorkspace.vue';
import '../../../css/compras/vue-workspace.css';

// Extrai exclusivamente o HTML que o Laravel ja autorizou e renderizou.
// Sem API adicional, sem alterar regras de estoque/financeiro ou permissao.
export function lerComprasRenderizadas(fallback, root) {
    if (!fallback || !root) return null;
    const text = el => (el?.textContent || '').replace(/\s+/g, ' ').trim();
    const safe = href => {
        if (!href) return '';
        try {
            const url = new URL(href, window.location.href);
            return url.origin === window.location.origin && /^https?:$/.test(url.protocol) ? url.href : '';
        } catch { return ''; }
    };
    const form = fallback.querySelector('.filtros-container form[method="GET"]');
    if (!form || !safe(form.action)) return null;
    const allowed = ['numero_nf', 'fornecedor_id', 'status', 'data_inicio', 'data_fim'];
    const filters = allowed.map(name => {
        const input = form.elements.namedItem(name);
        if (!(input instanceof HTMLInputElement || input instanceof HTMLSelectElement)) return null;
        const label = text(form.querySelector(`label[for="${name}"]`));
        if (!label) return null;
        return {
            name, label, type: input.type === 'select-one' ? 'select' : input.type,
            value: input.value, placeholder: input.placeholder || '',
            options: input instanceof HTMLSelectElement
                ? Array.from(input.options, option => ({value: option.value, label: text(option)})) : [],
        };
    });
    if (filters.some(f => !f)) return null;
    const summaries = Array.from(fallback.querySelectorAll(':scope > .row.g-3.mb-4 .card-body'))
        .slice(0, 4).map(card => ({
            label: text(card.querySelector('.small')),
            value: text(card.querySelector('.fs-4')),
        }));
    if (summaries.length !== 4 || summaries.some(x => !x.label || !x.value)) return null;
    const quickLinks = Array.from(fallback.querySelectorAll('.feux-compras-v2__atalho'))
        .map(a => ({label: text(a), href: safe(a.href), current: a.getAttribute('aria-current') === 'page'}))
        .filter(x => x.label && x.href);
    if (quickLinks.length < 4) return null;
    const cards = Array.from(fallback.querySelectorAll('.card')).filter(card =>
        card.querySelector('.table-responsive table tbody tr'));
    const groups = cards.map((card, groupNumber) => {
        const date = text(card.querySelector('.card-header .fw-bold.fs-5')) || 'Sem data';
        const rows = Array.from(card.querySelectorAll('.table-responsive table tbody tr')).map((tr, rowNumber) => {
            const td = Array.from(tr.querySelectorAll(':scope > td'));
            if (td.length !== 7) return null;
            const view = td[6].querySelector('a[title="Visualizar"], a[href]');
            const edit = td[6].querySelector('a[title="Editar"]');
            const remove = td[6].querySelector('form[method="POST"]');
            const delToken = remove?.querySelector('input[name="_token"]')?.value || '';
            const delMethod = remove?.querySelector('input[name="_method"]')?.value || '';
            const delAction = safe(remove?.action);
            const entry = {
                key: `${groupNumber}-${rowNumber}`,
                id: text(td[0]), nf: text(td[1].querySelector('.fw-semibold')) || text(td[1]),
                serie: text(td[1].querySelector('.small')), fornecedor: text(td[2]),
                valor: text(td[3]), status: text(td[4].querySelector('.badge')) || text(td[4]),
                estoque: '', financeiro: '',
                viewUrl: safe(view?.href), editUrl: safe(edit?.href),
                deleteAction: delAction && delToken && delMethod === 'DELETE' ? delAction : '',
                deleteToken: delToken,
            };
            const badges = Array.from(td[5].querySelectorAll('.badge'));
            entry.estoque = text(badges[0]);
            entry.financeiro = text(badges[1]);
            entry.estoqueTitle = badges[0]?.getAttribute('title') || '';
            entry.financeiroTitle = badges[1]?.getAttribute('title') || '';
            if (!entry.id || !entry.nf || !entry.viewUrl || badges.length !== 2 || !entry.status) return null;
            if (remove && !entry.deleteAction) return null;
            return entry;
        });
        if (rows.some(row => !row)) return null;
        return { key: String(groupNumber), date, rows };
    });
    if (groups.some(g => !g)) return null;
    const legacyRows = fallback.querySelectorAll('.table-responsive table tbody tr').length;
    if (groups.reduce((n, g) => n + g.rows.length, 0) !== legacyRows) return null;
    let pagination = Array.from(fallback.querySelectorAll('.pagination li')).map(li => {
        const anchor = li.querySelector('a[href]');
        const el = anchor || li.querySelector('span');
        return {
            label: text(el) || el?.getAttribute('aria-label') || '',
            href: safe(anchor?.href),
            current: li.classList.contains('active') || el?.getAttribute('aria-current') === 'page',
            disabled: li.classList.contains('disabled'),
        };
    }).filter(x => x.label);
    // Tambem aceita paginator Tailwind (sem classes Bootstrap .pagination).
    const serverPager = fallback.querySelector(':scope > .mt-4 nav[role="navigation"]');
    if (!pagination.length && serverPager) {
        const unique = new Set();
        pagination = Array.from(serverPager.querySelectorAll('a[href], span[aria-current="page"]'))
            .map(el => ({
                label: text(el) || el.getAttribute('aria-label') || 'Página',
                href: el.tagName === 'A' ? safe(el.href) : '',
                current: el.getAttribute('aria-current') === 'page', disabled: false,
            })).filter(p => {
                const key = `${p.label}|${p.href}|${p.current}`;
                if ((!p.href && !p.current) || unique.has(key)) return false;
                unique.add(key); return true;
            });
    }
    const paginationHasLinks = !!fallback.querySelector('.pagination a[href], :scope > .mt-4 nav[role="navigation"] a[href]');
    if (paginationHasLinks && pagination.length === 0) return null; // Nao esconder paginacao nativa sem equivalencia.
    const notifications = Array.from(fallback.querySelectorAll(':scope > .alert'))
        .map(el => ({text: text(el), type: el.classList.contains('alert-danger') ? 'error' : 'success'}))
        .filter(n => n.text);
    // Se nao ha registros, usa o mesmo estado vazio do servidor.
    const empty = text(fallback.querySelector('.card-body h5')) || 'Nenhuma compra encontrada';
    return {
        indexUrl: safe(root.dataset.indexUrl), createUrl: safe(root.dataset.createUrl),
        filterAction: safe(form.action), filters, summaries, quickLinks, groups,
        pagination, notifications, empty,
    };
}

function bootComprasWorkspace() {
    const root = document.querySelector('[data-feux-compras-workspace-vue]');
    if (!root) return;
    const fallback = document.querySelector('.cadastro.feux-listagem-compras');
    const dados = lerComprasRenderizadas(fallback, root);
    if (!dados?.indexUrl || !dados.createUrl || !dados.groups || !dados.quickLinks.length) return;
    let app;
    try {
        app = createApp(ComprasWorkspace, dados);
        app.mount(root);
        if (!root.querySelector('[data-feux-compras-app]')) throw new Error('Vue nao gerou workspace');
        fallback.hidden = true;
        fallback.setAttribute('aria-hidden', 'true');
        fallback.style.display = 'none';
        root.hidden = false;
    } catch (error) {
        try { app?.unmount(); } catch { /* Apenas fallback */ }
        root.hidden = true;
        fallback.hidden = false;
        fallback.removeAttribute('aria-hidden');
        fallback.style.removeProperty('display');
        console.error('FEUX P02A: renderizacao Vue falhou; Blade preservado.', error);
    }
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', bootComprasWorkspace, { once: true });
} else {
    bootComprasWorkspace();
}
