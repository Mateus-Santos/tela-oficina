<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';
import { useBarraContextual } from './useBarraContextual.js';

const props = defineProps({
  isEdit: {type: Boolean, required: true},
  back: {type: String, required: true},
});
const snapshot = ref({
  fornecedor:'', fornecedorId:'', numero:'', entrada:'', serie:'',
  itens:0, selecionados:0, anexos:0, total:'A calcular', errors:0,
});
const touched = ref(false);
const active = ref('dados');
const busy = ref(false);
const { barraVisivel, barraTopo } = useBarraContextual('[data-feux-compra-form-workspace] .sos-cf__hero');
let form, itemObserver, totalObserver, raf = 0;
const stages = computed(() => [
  {id:'dados', label:'Dados fiscais', icon:'bi-receipt', note:'Fornecedor, número e datas', done:!!(snapshot.value.fornecedorId && snapshot.value.numero && snapshot.value.entrada)},
  {id:'itens', label:'Produtos', icon:'bi-box-seam', note:'Seleção, quantidades e preços', done:snapshot.value.itens>0 && snapshot.value.selecionados===snapshot.value.itens},
  {id:'valores', label:'Valores', icon:'bi-calculator', note:'Totais e despesas', done:snapshot.value.selecionados>0},
  ...(!props.isEdit ? [{id:'anexos',label:'Documentos',icon:'bi-paperclip',note:'Anexos opcionais',done:snapshot.value.anexos>0}] : []),
]);
const requiredStages = computed(() => stages.value.filter(x=>x.id!=='anexos'));
const doneStages = computed(() => requiredStages.value.filter(x=>x.done).length);
const progress = computed(() => Math.round(doneStages.value / Math.max(1, requiredStages.value.length) * 100));
const formattedItems = computed(() => `${snapshot.value.selecionados}/${snapshot.value.itens} com produto selecionado`);
const completed = computed(() => requiredStages.value.every(x=>x.done));

function readNative() {
  if (!form) return;
  const select = form.querySelector('#fornecedor_id');
  const selected = select?.selectedOptions?.[0];
  const items = Array.from(form.querySelectorAll('#itens-container .compra-item'));
  const selectedItems = items.filter(el => {
    const id = el.querySelector('.item-produto-id')?.value?.trim();
    const quantity = Number(el.querySelector('.item-quantidade')?.value);
    return !!id && Number.isFinite(quantity) && quantity > 0;
  });
  const files = Array.from(form.querySelectorAll('#anexos-container input[type="file"]'))
    .filter(node => node.files && node.files.length > 0).length;
  const total = (form.querySelector('#valor-total-exibicao')?.textContent || '').replace(/\s+/g,' ').trim();
  snapshot.value = {
    fornecedor: select?.value && selected ? (selected.textContent || '').trim() : '',
    fornecedorId: select?.value || '',
    numero: form.querySelector('#numero_nf')?.value?.trim() || '',
    entrada: form.querySelector('#data_entrada')?.value || '',
    serie: form.querySelector('#serie_nf')?.value?.trim() || '',
    itens: items.length,
    selecionados: selectedItems.length,
    anexos: files,
    total: total || 'A calcular',
    errors: form.querySelectorAll('#compra-erros li').length,
  };
}
function scheduleRead() {
  if (raf) return;
  raf = window.requestAnimationFrame(() => { raf=0; readNative(); });
}
function onFormChange(event) {
  if (event?.isTrusted) touched.value=true;
  scheduleRead();
}
function goTo(id) {
  const node = form?.querySelector(`#feux-compra-g14-${id}`);
  if (!node) return;
  if (id==='anexos') {
    // Utilizar a API Bootstrap preexistente, sem alterar seu contrato.
    const collapse = form.querySelector('#anexos-compra');
    if (collapse && !collapse.classList.contains('show')) {
      form.querySelector('[data-bs-target="#anexos-compra"]')?.click();
    }
  }
  active.value=id;
  try { node.focus({preventScroll:true}); } catch { /* foco indisponivel */ }
  node.scrollIntoView({behavior:window.matchMedia?.('(prefers-reduced-motion: reduce)').matches?'auto':'smooth',block:'start'});
}
function addItem() {
  form?.querySelector('#btn-adicionar-item')?.click();
  goTo('itens');
  scheduleRead();
}
function submitNative() {
  if (!form || busy.value) return;
  const submit = form.querySelector('[data-feux-g14-salvar-topo][type="submit"]');
  if (!submit) return;
  busy.value=true;
  try {
    if (typeof form.requestSubmit==='function') form.requestSubmit(submit);
    else submit.click();
  } finally {
    // requestSubmit pode bloquear a acao por validacao HTML5; liberar para corrigir e tentar de novo.
    busy.value=false;
  }
}
onMounted(() => {
  form = document.querySelector('.cadastro.feux-compra.feux-compras-g14 > form#compra-form');
  if (!form) return;
  form.addEventListener('input',onFormChange,{passive:true});
  form.addEventListener('change',onFormChange,{passive:true});
  const items = form.querySelector('#itens-container');
  if (items && 'MutationObserver' in window) {
    itemObserver=new MutationObserver(scheduleRead);
    itemObserver.observe(items,{childList:true,subtree:true});
  }
  const total=form.querySelector('#valor-total-exibicao');
  if (total && 'MutationObserver' in window) {
    totalObserver=new MutationObserver(scheduleRead);
    totalObserver.observe(total,{childList:true,characterData:true,subtree:true});
  }
  readNative();
});
onUnmounted(() => {
  if (raf) window.cancelAnimationFrame(raf);
  itemObserver?.disconnect();
  totalObserver?.disconnect();
  form?.removeEventListener('input',onFormChange);
  form?.removeEventListener('change',onFormChange);
});
</script>

<template>
  <section class="sos-cf" data-feux-compra-form-workspace aria-label="Workspace de cadastro e edição de compras">
    <header class="sos-cf__hero">
      <div class="sos-cf__topline"><a :href="back" class="sos-cf__back"><i class="bi bi-arrow-left" aria-hidden="true"></i> Compras</a><span class="sos-cf__pill">{{ isEdit ? 'Modo de edição' : 'Novo lançamento' }}</span></div>
      <div class="sos-cf__hero-content">
        <div><p class="sos-cf__eyebrow">SOS MECÂNICA · CENTRAL DE COMPRAS</p><h1>{{ isEdit ? 'Editar compra' : 'Cadastrar compra' }}</h1><p class="sos-cf__description">Preencha os dados fiscais, organize os produtos e revise o resumo antes de salvar.</p></div>
        <div class="sos-cf__actions"><button v-if="!isEdit" class="sos-cf__button sos-cf__button--outline" type="button" @click="goTo('anexos')"><i class="bi bi-paperclip" aria-hidden="true"></i> Documentos</button><a :href="back" class="sos-cf__button sos-cf__button--outline">Cancelar</a><button class="sos-cf__button sos-cf__button--accent" type="button" @click="submitNative"><i class="bi bi-check2-circle" aria-hidden="true"></i>{{ isEdit ? 'Salvar alterações' : 'Salvar compra' }}</button></div>
      </div>
      <div class="sos-cf__progress-wrap"><div><span>Preenchimento dos campos essenciais</span><strong>{{ progress }}%</strong></div><div class="sos-cf__progress" role="progressbar" :aria-valuenow="progress" aria-valuemin="0" aria-valuemax="100" aria-label="Etapas essenciais preenchidas"><span :style="{width:progress+'%'}"></span></div></div>
    </header>
    <nav v-show="barraVisivel" class="sos-cf__sticky" :style="{top: barraTopo + 'px'}" aria-label="Ações rápidas do formulário de compra">
      <strong class="sos-cf__sticky-title">{{ isEdit ? 'Editar compra' : 'Nova compra' }}</strong>
      <div class="sos-cf__sticky-actions">
        <button v-if="!isEdit" type="button" class="sos-cf__button sos-cf__button--plain" @click="goTo('anexos')"><i class="bi bi-paperclip" aria-hidden="true"></i> Documentos</button>
        <button type="button" class="sos-cf__button sos-cf__button--accent" @click="submitNative"><i class="bi bi-check2-circle" aria-hidden="true"></i> {{ isEdit ? 'Salvar alterações' : 'Salvar compra' }}</button>
      </div>
    </nav>

    <div class="sos-cf__overview" aria-label="Resumo em tempo real do formulário">
      <article class="sos-cf__metric"><span>Fornecedor</span><strong>{{ snapshot.fornecedor || 'A selecionar' }}</strong><small>{{ snapshot.numero ? 'NF '+snapshot.numero : 'Número da NF pendente' }}</small></article>
      <article class="sos-cf__metric"><span>Itens da compra</span><strong>{{ snapshot.itens }}</strong><small>{{ formattedItems }}</small></article>
      <article class="sos-cf__metric sos-cf__metric--money"><span>Prévia do total</span><strong>{{ snapshot.total }}</strong><small>Valor apresentado pelo formulário original</small></article>
      <article class="sos-cf__metric"><span>Documentos selecionados</span><strong>{{ isEdit ? 'Após salvar' : snapshot.anexos }}</strong><small>{{ isEdit ? 'Anexos vinculados nos detalhes da compra' : 'Arquivos opcionais nesta etapa' }}</small></article>
    </div>

    <div class="sos-cf__workspace-head"><div><p class="sos-cf__eyebrow sos-cf__eyebrow--dark">ÁREAS DE PREENCHIMENTO</p><h2>Organize sua compra</h2><p>Continue preenchendo os campos nas áreas abaixo. Seus dados continuam sendo enviados ao Laravel.</p></div><button type="button" class="sos-cf__button sos-cf__button--plain" @click="addItem"><i class="bi bi-plus-circle" aria-hidden="true"></i> Adicionar produto</button></div>
    <nav class="sos-cf__nav" aria-label="Navegação do formulário de compra">
      <button v-for="(step,i) in stages" :key="step.id" type="button" :class="['sos-cf__step',{'is-active':active===step.id,'is-done':step.done}]" :aria-current="active===step.id?'step':undefined" @click="goTo(step.id)"><span class="sos-cf__step-num">{{ step.done?'✓':i+1 }}</span><span class="sos-cf__step-text"><strong>{{ step.label }}</strong><small>{{ step.note }}</small></span><i :class="['bi',step.icon]" aria-hidden="true"></i></button>
    </nav>
    <div :class="['sos-cf__hint',{'sos-cf__hint--warning':snapshot.errors}]" role="status" aria-live="polite">
      <i :class="['bi',snapshot.errors?'bi-exclamation-circle':'bi-info-circle']" aria-hidden="true"></i>
      <span v-if="snapshot.errors">Existem {{ snapshot.errors }} mensagens de validação. Consulte o alerta no formulário antes de salvar.</span>
      <span v-else-if="completed">Os campos essenciais parecem preenchidos. Revise valores e documentos antes de salvar.</span>
      <span v-else>Complete os campos essenciais e selecione os produtos. As regras finais são verificadas pelo Laravel.</span>
      <span v-if="touched" class="sos-cf__dirty">Alterações ainda não salvas</span>
    </div>
  </section>
</template>
