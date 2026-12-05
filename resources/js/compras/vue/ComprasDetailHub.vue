<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';
import { useBarraContextual } from './useBarraContextual.js';

const props = defineProps({
  numeroCompra: {type:String,required:true}, status: {type:String,required:true},
  nf: {type:String,required:true}, fornecedor: {type:String,required:true},
  emissao: {type:String,default:''}, entrada: {type:String,default:''},
  valor: {type:String,required:true}, itens: {type:String,required:true},
  anexos: {type:String,required:true}, back: {type:String,required:true},
  edit: {type:String,default:''}, duplicate: {type:String,default:''},
  canApprove: {type:Boolean,default:false}, route: {type:Object,required:true},
  nativeActions: {type:Object,default:()=>({start:'',cancel:'',reverse:''})},
});
const focusMode = ref(false);
const activeSection = ref('resumo');
const navOpen = ref(false);
const { barraVisivel, barraTopo } = useBarraContextual('[data-feux-compras-detail-hub] .sos-cd__hero');
const moreActions = ref(null);
let observer;
const labels = {
  resumo: ['Visão geral', 'bi-grid-1x2'],
  itens: ['Produtos e conferência', 'bi-box-seam'],
  anexos: ['Documentos', 'bi-paperclip'],
  devolucoes: ['Devoluções', 'bi-arrow-return-left'],
  integracoes: ['Estoque e financeiro', 'bi-diagram-3'],
  operacoes: ['Operações', 'bi-lightning-charge'],
};
const sections = computed(() => Object.keys(labels)
  .filter(key => props.route[key])
  .map(key => ({key, label:labels[key][0], icon:labels[key][1], target:props.route[key]})));
const statusCode = computed(() => {
  const s = props.status.toLocaleLowerCase('pt-BR');
  if (s.includes('aprovad')) return 'aprovada';
  if (s.includes('confer')) return 'conferindo';
  if (s.includes('cancelad')) return 'cancelada';
  return 'pendente';
});
const phase = computed(() => statusCode.value === 'pendente' ? 0 : statusCode.value === 'conferindo' ? 1 : statusCode.value === 'aprovada' ? 2 : -1);
const instruction = computed(() => ({
  pendente:'Revise os documentos e inicie a conferência quando a mercadoria chegar.',
  conferindo:'Confira quantidades recebidas, avarias e itens aceitos antes da aprovação.',
  aprovada:'Compra aprovada. Estoque e financeiro são operações separadas, com registros próprios.',
  cancelada:'Compra cancelada. Consulte o histórico, documentos e eventuais estornos.',
})[statusCode.value]);

function openSection(key) {
  const id = props.route[key];
  const node = id && document.getElementById(id);
  if (!node) return;
  activeSection.value = key;
  navOpen.value = false;
  try { node.focus({preventScroll:true}); } catch { /* Foco nativo não disponível */ }
  node.scrollIntoView({behavior:window.matchMedia?.('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth',block:'start'});
}
function closeMore() { if (moreActions.value) moreActions.value.open = false; }
function toggleFocus() {
  focusMode.value = !focusMode.value;
  const root = document.querySelector('.cadastro.feux-compras-g14.sos-cd-active');
  root?.classList.toggle('sos-cd-compact', focusMode.value);
}
onMounted(() => {
  const nodes = sections.value.map(s => document.getElementById(s.target)).filter(Boolean);
  if ('IntersectionObserver' in window && nodes.length) {
    observer = new IntersectionObserver(entries => {
      const top = entries.filter(x => x.isIntersecting).sort((a,b)=>a.boundingClientRect.top-b.boundingClientRect.top)[0];
      if (top) {
        const found=sections.value.find(s=>s.target===top.target.id);
        if(found) activeSection.value=found.key;
      }
    }, {rootMargin:'-14% 0px -70% 0px',threshold:0});
    nodes.forEach(node=>observer.observe(node));
  }
});
onUnmounted(() => {
  observer?.disconnect();
  document.querySelector('.cadastro.feux-compras-g14')?.classList.remove('sos-cd-compact');
});
</script>

<template>
  <div class="sos-cd" data-feux-compras-detail-hub>
    <header class="sos-cd__hero">
      <div class="sos-cd__hero-top">
        <div class="sos-cd__breadcrumb"><a :href="back"><i class="bi bi-arrow-left" aria-hidden="true"></i> Compras</a><span aria-hidden="true">/</span><span>{{ numeroCompra }}</span></div>
        <span :class="['sos-cd__status',`sos-cd__status--${statusCode}`]"><span class="sos-cd__status-dot"></span>{{ status }}</span>
      </div>
      <div class="sos-cd__hero-content">
        <div class="sos-cd__identity">
          <p class="sos-cd__eyebrow">COMPRA · {{ numeroCompra }}</p>
          <h1>NF {{ nf }}</h1>
          <p class="sos-cd__subtitle">{{ fornecedor }}</p>
          <div class="sos-cd__total"><span>Valor total da NF</span><strong>{{ valor }}</strong></div>
        </div>
        <div class="sos-cd__hero-actions" aria-label="Ações da compra">
          <button v-if="statusCode==='pendente' && nativeActions.start" type="submit" :form="nativeActions.start" class="sos-cd__button sos-cd__button--accent"><i class="bi bi-clipboard-check" aria-hidden="true"></i> Iniciar conferência</button>
          <a v-else-if="statusCode==='pendente' && edit" :href="edit" class="sos-cd__button sos-cd__button--accent"><i class="bi bi-pencil" aria-hidden="true"></i> Editar</a>
          <button v-else-if="statusCode==='conferindo' && canApprove" type="button" class="sos-cd__button sos-cd__button--accent" data-bs-toggle="modal" data-bs-target="#modalAprovarCompra"><i class="bi bi-check-circle" aria-hidden="true"></i> Aprovar compra</button>
          <button v-else-if="statusCode==='conferindo'" type="button" class="sos-cd__button sos-cd__button--accent" @click="openSection('itens')"><i class="bi bi-box-seam" aria-hidden="true"></i> Conferir itens</button>
          <button v-else-if="statusCode==='aprovada'" type="button" class="sos-cd__button sos-cd__button--accent" @click="openSection(route.integracoes?'integracoes':'operacoes')"><i class="bi bi-diagram-3" aria-hidden="true"></i> Estoque e financeiro</button>
          <button v-else type="button" class="sos-cd__button sos-cd__button--accent" @click="openSection('operacoes')">Consultar histórico</button>
          <details ref="moreActions" class="sos-cd__more" @keydown.esc="closeMore">
            <summary class="sos-cd__button sos-cd__button--outline"><i class="bi bi-three-dots" aria-hidden="true"></i> Mais ações</summary>
            <div class="sos-cd__more-items" aria-label="Outras ações autorizadas">
              <a v-if="edit" :href="edit" @click="closeMore"><i class="bi bi-pencil" aria-hidden="true"></i> Editar</a>
              <a v-if="duplicate" :href="duplicate" @click="closeMore"><i class="bi bi-files" aria-hidden="true"></i> Duplicar compra</a>
              <button v-if="nativeActions.cancel" type="submit" :form="nativeActions.cancel" class="sos-cd__danger"><i class="bi bi-x-circle" aria-hidden="true"></i> Cancelar compra</button>
              <button v-if="nativeActions.reverse" type="submit" :form="nativeActions.reverse" class="sos-cd__danger"><i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i> Estornar e cancelar</button>
              <button type="button" @click="openSection('operacoes');closeMore()"><i class="bi bi-lightning-charge" aria-hidden="true"></i> Operações detalhadas</button>
              <button v-if="route.devolucoes" type="button" @click="openSection('devolucoes');closeMore()"><i class="bi bi-arrow-return-left" aria-hidden="true"></i> Devoluções</button>
            </div>
          </details>
        </div>
      </div>
      <div class="sos-cd__steps" aria-label="Etapas da compra">
        <div v-for="(s,i) in ['Cadastro','Conferência','Aprovação']" :key="s" :class="['sos-cd__step', { 'is-done': phase > i, 'is-current': phase === i, 'is-disabled': phase < 0 }]"><span class="sos-cd__step-num">{{ phase > i ? '✓' : i+1 }}</span><span>{{ s }}</span></div>
      </div>
    </header>
    <nav v-show="barraVisivel" class="sos-cd__sticky" :style="{top: barraTopo + 'px'}" aria-label="Ações rápidas da compra">
      <strong class="sos-cd__sticky-title">{{ numeroCompra }} · NF {{ nf }}</strong>
      <div class="sos-cd__sticky-actions">
        <button v-if="statusCode==='pendente' && nativeActions.start" type="submit" :form="nativeActions.start" class="sos-cd__button sos-cd__button--accent">Iniciar conferência</button>
        <a v-else-if="statusCode==='pendente' && edit" :href="edit" class="sos-cd__button sos-cd__button--accent">Editar</a>
        <button v-else-if="statusCode==='conferindo' && canApprove" type="button" class="sos-cd__button sos-cd__button--accent" data-bs-toggle="modal" data-bs-target="#modalAprovarCompra">Aprovar</button>
        <button v-else-if="statusCode==='conferindo'" type="button" class="sos-cd__button sos-cd__button--accent" @click="openSection('itens')">Conferir itens</button>
        <button v-else-if="statusCode==='aprovada'" type="button" class="sos-cd__button sos-cd__button--accent" @click="openSection(route.integracoes?'integracoes':'operacoes')">Estoque e financeiro</button>
        <button type="button" class="sos-cd__button sos-cd__button--outline" @click="openSection('anexos')">Documentos</button>
        <button type="button" class="sos-cd__button sos-cd__button--outline" @click="openSection('operacoes')">Operações</button>
      </div>
    </nav>

    <details class="sos-cd__extra">
      <summary>Mais informações da compra <i class="bi bi-chevron-down" aria-hidden="true"></i></summary>
      <div class="sos-cd__stats" aria-label="Resumo da compra">
        <div class="sos-cd__stat sos-cd__stat--amount"><span>Valor total da NF</span><strong>{{ valor }}</strong></div>
        <div class="sos-cd__stat"><span>Produtos</span><strong>{{ itens }}</strong></div>
        <div class="sos-cd__stat"><span>Documentos</span><strong>{{ anexos }}</strong></div>
        <div class="sos-cd__stat"><span>Entrada</span><strong>{{ entrada || '—' }}</strong><small>Emissão: {{ emissao || '—' }}</small></div>
      </div>
      <p class="sos-cd__context"><i class="bi bi-info-circle" aria-hidden="true"></i> {{ instruction }}</p>
    </details>

    <div class="sos-cd__nav-head"><div><p class="sos-cd__eyebrow">WORKSPACE DA COMPRA</p><h2>Detalhes e operações</h2></div><div class="sos-cd__nav-tools"><button type="button" class="sos-cd__button sos-cd__button--outline" :aria-pressed="focusMode" @click="toggleFocus"><i class="bi bi-arrows-collapse" aria-hidden="true"></i>{{ focusMode ? 'Espaçamento normal' : 'Visão compacta' }}</button><button class="sos-cd__button sos-cd__button--outline sos-cd__mobile-only" type="button" :aria-expanded="navOpen" aria-controls="sos-cd-section-nav" @click="navOpen=!navOpen"><i class="bi bi-list" aria-hidden="true"></i> Seções</button></div></div>
    <nav id="sos-cd-section-nav" :class="['sos-cd__navigation',{'sos-cd__navigation--open':navOpen}]" aria-label="Navegação da compra">
      <button v-for="sec in sections" :key="sec.key" type="button" :class="['sos-cd__nav-button',{'is-active':activeSection===sec.key}]" :aria-current="activeSection===sec.key ? 'location':undefined" @click="openSection(sec.key)"><i :class="['bi',sec.icon]" aria-hidden="true"></i><span>{{ sec.label }}</span><i class="bi bi-arrow-down-right" aria-hidden="true"></i></button>
    </nav>
    <p class="sos-cd__section-hint">Selecione uma seção para consultar os formulários e registros oficiais.</p>
  </div>
</template>
