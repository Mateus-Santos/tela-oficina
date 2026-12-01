import { createApp } from 'vue';
import AprovacaoWorkspace from './AprovacaoWorkspace.vue';
import '../../../css/compras/vue-aprovacao.css';

// Leitura dos indicadores e das acoes que o proprio Laravel JA renderizou.
// Nenhum endpoint, formulario, permissao ou estado de negocio nasce no Vue.
const text = node => (node?.textContent || '').replace(/\s+/g, ' ').trim();

export function lerContratoAprovacao(root) {
  if (!root?.classList.contains('sos-cd-active')) return null;
  const heading = root.querySelector('.feux-compras-g14__show-heading');
  const label = text(heading?.querySelector('span'));
  const status = label.split('·')[0]?.trim().toLocaleLowerCase('pt-BR');
  if (!['conferindo','aprovada'].includes(status)) return null;
  const numero = text(heading?.querySelector('strong'));
  if (!/^Compra #\d+$/.test(numero) || !label.includes('NF ')) return null;
  const nf = label.split('NF ').slice(1).join('NF ').trim();
  const situation = root.querySelector('#feux-compra-situacao');
  const integrations = root.querySelector('#feux-compra-integracoes');
  const actionsAnchor = root.querySelector('#feux-compra-g14-acoes');
  const itemsAnchor = root.querySelector('#feux-compra-g14-itens');
  const docsAnchor = root.querySelector('#feux-compra-g14-anexos');
  if (!nf || !situation || !integrations || !actionsAnchor || !itemsAnchor || !docsAnchor) return null;
  const operations = actionsAnchor.nextElementSibling;
  const items = itemsAnchor.nextElementSibling;
  if (!operations?.classList.contains('card') || !items?.classList.contains('card')) return null;
  const approval = operations.querySelector('button[data-bs-target="#modalAprovarCompra"]');
  const canReviewApproval = !!approval && !!document.getElementById('modalAprovarCompra');
  const integrationsCard = integrations.nextElementSibling?.classList.contains('card') ? integrations.nextElementSibling : null;
  const columns = integrationsCard ? Array.from(integrationsCard.querySelectorAll('.row.g-4 > .col-12')) : [];
  // Nao montar um painel aprovado sem as duas regioes originais.
  if (status === 'aprovada' && (columns.length !== 2 || !columns[0].querySelector('h3') || !columns[1].querySelector('h3'))) return null;
  const stock = text(columns[0]?.querySelector('.badge')) || 'Não informado';
  const financial = text(columns[1]?.querySelector('.badge')) || 'Não informado';
  const financeButton = integrationsCard?.querySelector('button[data-bs-target="#modalGerarContaCompra"]');
  const canReviewFinance = !!financeButton && !!document.getElementById('modalGerarContaCompra');
  const stockForm = columns[0]?.querySelector('form[method="POST"] button[type="submit"]');
  const canReviewStock = !!stockForm && !stockForm.disabled;
  const nfCard = Array.from(root.querySelectorAll(':scope > .card')).find(card =>
    Array.from(card.querySelectorAll('h2')).some(h => text(h).toLocaleLowerCase('pt-BR').includes('dados da nota fiscal')));
  const financeSummary = Array.from(root.querySelectorAll(':scope > .card')).find(card =>
    Array.from(card.querySelectorAll('h2')).some(h => text(h).toLocaleLowerCase('pt-BR').includes('resumo financeiro')));
  if (!nfCard || !financeSummary) return null;
  const total = text(financeSummary.querySelector('.fs-4'));
  if (!total) return null;
  const dateElements = Array.from(nfCard.querySelectorAll('.row.g-3 > div'));
  const entrada = dateElements.find(x => text(x.querySelector('.text-muted.small')).toLocaleLowerCase('pt-BR') === 'entrada');
  const entradaData = text(entrada?.querySelector('.fw-semibold')) || 'Não informada';
  const hasReturns = !!document.getElementById('devolucoes-compra-titulo');
  return {
    numero, nf, status, total, entradaData, stock, financial,
    canReviewApproval, canReviewFinance, canReviewStock,
    hasReturns, approval, financeButton, stockForm,
    actionsAnchor, itemsAnchor, docsAnchor, integrations,
    stockSection: columns[0] || null, financeSection: columns[1] || null,
    approvalModal:document.getElementById('modalAprovarCompra'),
    financeModal:document.getElementById('modalGerarContaCompra'),
  };
}

export default function inicializarPainelAprovacao() {
  const root = document.querySelector('.cadastro.feux-compras-g14.sos-cd-active');
  if (!root || root.querySelector('[data-feux-p02e-mount]')) return;
  const contract=lerContratoAprovacao(root);
  if (!contract) return; // Contrato incompleto: nenhum efeito sobre as operacoes nativas.
  const mount=document.createElement('div');
  mount.setAttribute('data-feux-p02e-mount','');
  mount.hidden=true;
  root.insertBefore(mount,contract.integrations);
  let app;
  try {
    app=createApp(AprovacaoWorkspace,{contract});
    app.mount(mount);
    if (!mount.querySelector('[data-feux-aprovacao-workspace]')) throw new Error('Vue P02E incompleto');
    root.classList.add('sos-ca-active');
    mount.hidden=false;
  } catch(error) {
    try {app?.unmount();} catch {/* preservar Blade */}
    root.classList.remove('sos-ca-active');
    mount.remove();
    console.error('P02E: aprovacao Vue indisponivel; operacoes nativas intactas.',error);
  }
}
