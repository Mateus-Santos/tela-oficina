import { createApp } from 'vue';
import ConferenciaWorkspace from './ConferenciaWorkspace.vue';
import '../../../css/compras/vue-conferencia.css';

// Indicadores sao apenas leitura de campos renderizados pelo Laravel.
// Nenhum valor e enviado, corrigido, inserido ou conciliado pela camada Vue.
function texto(node) { return (node?.textContent || '').replace(/\s+/g, ' ').trim(); }
const nameOf = (id,field) => `itens[${id}][${field}]`;

export function lerContratoConferencia(root) {
  if (!root || !root.classList.contains('sos-cd-active')) return null;
  const form = root.querySelector('form[data-feux-conferencia-v3]');
  const anchor = root.querySelector('#feux-compra-g14-itens');
  if (!form || !anchor || anchor.parentElement !== root || form.method.toUpperCase() !== 'POST') return null;
  if (!form.querySelector('input[name="_token"]')) return null;
  const original = form.querySelector('button[type="submit"]');
  if (!original) return null;
  const tr = Array.from(form.querySelectorAll('table tbody tr'));
  if (!tr.length || tr.length > 250) return null;
  const ids = new Set();
  const lines = [];
  for (const row of tr) {
    const qty = row.querySelector('input[name$="[quantidade_conferida]"]');
    const match = qty?.name?.match(/^itens\[(\d+)\]\[quantidade_conferida\]$/);
    const span = row.querySelector('[data-feux-quantidade-nf]');
    if (!match || !span || ids.has(match[1])) return null;
    const id = match[1]; ids.add(id);
    const damaged = row.querySelector('input[name="'+nameOf(id,'quantidade_avariada')+'"]');
    const accepted = row.querySelector('input[name="'+nameOf(id,'quantidade_aceita')+'"]');
    const reason = row.querySelector('textarea[name="'+nameOf(id,'observacao_divergencia')+'"]');
    if (!damaged || !accepted || !reason) return null;
    const product = texto(row.cells?.[0]?.querySelector('a.fw-bold, strong')) || `Item ${id}`;
    const description = texto(row.cells?.[1]);
    const nf = Number(span.getAttribute('data-feux-quantidade-nf'));
    if (!Number.isFinite(nf) || nf < 0) return null;
    lines.push({id, name:product, description, expected:nf, row, qty, damaged, accepted, reason});
  }
  const heading = texto(root.querySelector('.feux-compras-g14__show-heading strong'));
  const nfText = texto(root.querySelector('.feux-compras-g14__show-heading span'));
  const nativeApprove = root.querySelector('button[data-bs-target="#modalAprovarCompra"]');
  const canApprove = !!nativeApprove && !!document.querySelector('#modalAprovarCompra');
  return {form,anchor,lines,heading,nfText,original,canApprove};
}

export default function inicializarEstacaoConferencia() {
  const root = document.querySelector('.cadastro.feux-compras-g14.sos-cd-active');
  if (!root || root.querySelector('[data-feux-estacao-conferencia-mount]')) return;
  const contract = lerContratoConferencia(root);
  if (!contract) return; // Fora de conferencia, ou contrato inesperado: Blade intacto.
  const mount=document.createElement('div');
  mount.setAttribute('data-feux-estacao-conferencia-mount','');
  mount.hidden=true;
  root.insertBefore(mount,contract.anchor);
  let app;
  try {
    app=createApp(ConferenciaWorkspace, {
      form:contract.form,
      lines:contract.lines,
      heading:contract.heading,
      nfText:contract.nfText,
      canApprove:contract.canApprove,
    });
    app.mount(mount);
    if (!mount.querySelector('[data-feux-estacao-conferencia]')) throw new Error('Montagem Vue incompleta');
    root.classList.add('sos-ce-active');
    mount.hidden=false;
  } catch(error) {
    try {app?.unmount();} catch { /* fallback */ }
    root.classList.remove('sos-ce-active');
    mount.remove();
    console.error('P02D: conferencia Vue indisponivel; formulario nativo intacto.',error);
  }
}
