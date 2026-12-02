import { createApp } from 'vue';
import ComprasDetailHub from './ComprasDetailHub.vue';
import inicializarEstacaoConferencia from './conferencia-main.js';
import inicializarPainelAprovacao from './aprovacao-main.js';
import prepararFrontendP04 from './p04-operacoes-mobile.js';
import '../../../css/compras/vue-detail.css';

// Esta tela nao cria operacoes, apenas extrai conteudo ja renderizado/autorizado no Blade.
// Em caso de divergencia no DOM, mantem a interface original inteiramente operacional.
export function lerDetalheCompra(root) {
    if (!root) return null;
    const text = node => (node?.textContent || '').replace(/\s+/g, ' ').trim();
    const sameOrigin = href => {
        if (!href) return '';
        try {
            const url = new URL(href, window.location.href);
            return url.origin === window.location.origin && /^https?:$/.test(url.protocol) ? url.href : '';
        } catch { return ''; }
    };
    const toolbar = root.querySelector(':scope > .feux-compras-g14__show-toolbar');
    const nativeHeader = root.querySelector(':scope > .list-header');
    const nativeNav = root.querySelector(':scope > .feux-compras-v2__navegacao');
    if (!toolbar || !nativeHeader || !nativeNav) return null;
    const heading = toolbar.querySelector('.feux-compras-g14__show-heading');
    const numeroCompra = text(heading?.querySelector('strong'));
    const titulo = text(heading?.querySelector('span'));
    if (!/^Compra #\d+$/.test(numeroCompra) || !titulo.includes('NF ')) return null;
    const status = titulo.split('·')[0]?.trim() || 'Situação não informada';
    const nf = titulo.split('NF ').slice(1).join('NF ').trim();
    const findCard = title => Array.from(root.querySelectorAll(':scope > .card'))
        .find(card => Array.from(card.querySelectorAll('h2')).some(h => text(h).toLocaleLowerCase('pt-BR').includes(title.toLocaleLowerCase('pt-BR'))));
    const nota = findCard('Dados da nota fiscal');
    const financeiro = findCard('Resumo financeiro');
    const itensCard = root.querySelector('#feux-compra-g14-itens')?.nextElementSibling;
    const anexosCard = root.querySelector('#feux-compra-g14-anexos')?.nextElementSibling;
    const acoesCard = root.querySelector('#feux-compra-g14-acoes')?.nextElementSibling;
    if (!nota || !financeiro || !itensCard?.classList.contains('card') || !anexosCard?.classList.contains('card') || !acoesCard?.classList.contains('card')) return null;
    const getNota = label => {
        const found = Array.from(nota.querySelectorAll('.row.g-3 > div'))
            .find(item => text(item.querySelector('.text-muted.small')).toLocaleLowerCase('pt-BR') === label.toLocaleLowerCase('pt-BR'));
        return text(found?.querySelector('.fw-semibold'));
    };
    const fornecedor = getNota('Fornecedor');
    const emissao = getNota('Emissão');
    const entrada = getNota('Entrada');
    const valor = text(financeiro.querySelector('.fs-4'));
    const itens = text(itensCard.querySelector('.badge'));
    const anexos = text(anexosCard.querySelector('.badge'));
    if (!nf || !fornecedor || !valor || !itens || !anexos) return null;
    const back = sameOrigin(toolbar.querySelector('a[href*="compras"]')?.href);
    const edit = sameOrigin(Array.from(toolbar.querySelectorAll('a[href]')).find(a => text(a) === 'Editar')?.href);
    const duplicate = sameOrigin(Array.from(toolbar.querySelectorAll('a[href]')).find(a => text(a).includes('Duplicar'))?.href);
    const canApprove = !!toolbar.querySelector('button[data-bs-target="#modalAprovarCompra"]')
        && !!document.querySelector('#modalAprovarCompra');
    if (!back) return null;
    const route = {
        resumo: 'feux-compra-situacao',
        itens: 'feux-compra-g14-itens',
        anexos: 'feux-compra-g14-anexos',
        operacoes: 'feux-compra-g14-acoes',
    };
    const integracoes = root.querySelector('#feux-compra-integracoes');
    if (integracoes?.nextElementSibling?.classList.contains('card')) route.integracoes = 'feux-compra-integracoes';
    if (document.getElementById('devolucoes-compra-titulo')) route.devolucoes = 'devolucoes-compra-titulo';
    for (const anchor of Object.values(route)) {
        if (!document.getElementById(anchor)) return null;
    }
    return {
        numeroCompra, status, nf, fornecedor, emissao, entrada, valor, itens, anexos,
        back, edit, duplicate, canApprove, route,
    };
}

export default function inicializarPainelDetalheVue() {
    const root = document.querySelector('.cadastro.feux-compras-g14');
    if (!root || root.querySelector('[data-feux-compras-detail-vue]')) return;
    const dados = lerDetalheCompra(root);
    if (!dados) return; // A tela Blade permanece, inclusive scripts existentes.
    const mount = document.createElement('div');
    mount.setAttribute('data-feux-compras-detail-vue', '');
    mount.hidden = true;
    root.insertBefore(mount, root.firstElementChild);
    let app;
    let complementoP04;
    try {
        complementoP04 = prepararFrontendP04(root);
        dados.nativeActions = complementoP04.actions;
        app = createApp(ComprasDetailHub, dados);
        app.mount(mount);
        if (!mount.querySelector('[data-feux-compras-detail-hub]')) throw new Error('Vue sem conteudo de detalhes');
        root.classList.add('sos-cd-active');
        mount.hidden = false;
        complementoP04.ativarMobile();
        // O painel operacional e independente: uma falha nao desativa o cockpit P02B.
        try { inicializarEstacaoConferencia(); } catch (error) { console.error('P02D: estacao de conferencia indisponivel; conferencia nativa preservada.', error); }
        try { inicializarPainelAprovacao(); } catch (error) { console.error('P02E: painel de aprovacao indisponivel; operacoes nativas preservadas.', error); }
    } catch (error) {
        try { complementoP04?.cleanup(); } catch { /* fallback nativo */ }
        try { app?.unmount(); } catch { /* manter fallback */ }
        root.classList.remove('sos-cd-active');
        mount.remove();
        console.error('P02B: falha de montagem; interface Blade preservada.', error);
    }
}
