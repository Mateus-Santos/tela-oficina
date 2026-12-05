import { createApp } from 'vue';
import CompraFormWorkspace from './CompraFormWorkspace.vue';
import '../../../css/compras/vue-form.css';

// Progressivo e nao destrutivo: o DOM do formulario continua sendo do Blade/Laravel.
// Regras de negocio, mascara, busca, itens e anexos continuam nos scripts nativos.
function sameOrigin(href) {
  if (!href) return '';
  try {
    const url = new URL(href, window.location.href);
    return url.origin === window.location.origin && /^https?:$/.test(url.protocol) ? url.href : '';
  } catch { return ''; }
}

export function lerContratoFormularioCompra(root) {
  if (!root || !root.matches('.cadastro.feux-compra.feux-compras-g14')) return null;
  const form = root.querySelector(':scope > form#compra-form');
  const header = root.querySelector(':scope > .list-header');
  if (!form || !header || form.querySelector('[data-feux-compra-form-workspace]')) return null;
  const anchors = ['dados','itens','valores','anexos'];
  for (const name of anchors) {
    if (!form.querySelector(`#feux-compra-g14-${name}`)) return null;
  }
  const required = ['#fornecedor_id','#numero_nf','#data_entrada','#itens-container','#valor-total-exibicao','#btn-adicionar-item'];
  for (const name of required) {
    if (!form.querySelector(name)) return null;
  }
  if (!form.querySelector('input[name="_token"]')) return null;
  const isEdit = !!form.querySelector('input[name="_method"][value="PUT"]');
  if (!isEdit && form.querySelector('input[name="_method"]')) return null;
  const topSubmit = form.querySelector('[data-feux-g14-salvar-topo][type="submit"]');
  if (!topSubmit) return null;
  const originalBack = form.querySelector('.feux-compras-g14__cta a[href]');
  const back = sameOrigin(originalBack?.href);
  if (!back) return null;
  return { isEdit, back, form, topSubmit };
}

export default function inicializarWorkspaceFormularioCompra() {
  const root = document.querySelector('.cadastro.feux-compra.feux-compras-g14');
  if (!root || root.classList.contains('sos-cf-active')) return;
  const contract = lerContratoFormularioCompra(root);
  if (!contract) return; // Em caso de divergencia, a UI Blade fica integralmente funcional.

  const mount = document.createElement('div');
  mount.setAttribute('data-feux-compra-form-mount', '');
  mount.hidden = true;
  root.insertBefore(mount, contract.form);
  let app;
  try {
    app = createApp(CompraFormWorkspace, { isEdit: contract.isEdit, back: contract.back });
    app.mount(mount);
    if (!mount.querySelector('[data-feux-compra-form-workspace]')) throw new Error('Vue sem workspace');
    root.classList.add('sos-cf-active');
    mount.hidden = false;
    // O aviso de 30 minutos continua manual e fora do DOM gerenciado pelo Vue.
    const rascunho = root.querySelector(':scope > .feux07-rascunho');
    if (rascunho) mount.after(rascunho);
  } catch (error) {
    try { app?.unmount(); } catch { /* fallback integral */ }
    root.classList.remove('sos-cf-active');
    mount.remove();
    console.error('P02C: Vue indisponivel, formulario Blade mantido.', error);
  }
}
