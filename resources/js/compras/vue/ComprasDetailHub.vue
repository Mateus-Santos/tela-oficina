<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';

const props = defineProps({
  numeroCompra: {type:String,required:true}, status: {type:String,required:true},
  nf: {type:String,required:true}, fornecedor: {type:String,required:true},
  emissao: {type:String,default:''}, entrada: {type:String,default:''},
  valor: {type:String,required:true}, itens: {type:String,required:true},
  anexos: {type:String,required:true}, back: {type:String,required:true},
  edit: {type:String,default:''}, duplicate: {type:String,default:''},
  canApprove: {type:Boolean,default:false}, route: {type:Object,required:true},
  alerts: {type:Array,default:()=>[]},
});
const focusMode = ref(false);
const activeSection = ref('resumo');
const navOpen = ref(false);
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
        <div><p class="sos-cd__eyebrow">CENTRAL DE COMPRAS · VISÃO OPERACIONAL</p><h1>{{ numeroCompra }} <span>· NF {{ nf }}</span></h1><p class="sos-cd__subtitle">{{ fornecedor }}</p></div>
        <div class="sos-cd__hero-actions">
          <a v-if="edit" :href="edit" class="sos-cd__button sos-cd__button--accent"><i class="bi bi-pencil-square" aria-hidden="true"></i> Editar</a>
          <button v-else-if="canApprove" type="button" class="sos-cd__button sos-cd__button--accent" data-bs-toggle="modal" data-bs-target="#modalAprovarCompra"><i class="bi bi-check2-circle" aria-hidden="true"></i> Aprovar compra</button>
          <button v-else type="button" class="sos-cd__button sos-cd__button--accent" @click="openSection(statusCode==='conferindo'?'itens':'operacoes')"><i class="bi bi-arrow-right-circle" aria-hidden="true"></i> Ver próximas ações</button>
          <a v-if="duplicate" :href="duplicate" class="sos-cd__button sos-cd__button--outline"><i class="bi bi-files" aria-hidden="true"></i> Duplicar</a>
        </div>
      </div>
      <div class="sos-cd__steps" aria-label="Etapas da compra">
        <div v-for="(s,i) in ['Cadastro','Conferência','Aprovação']" :key="s" :class="['sos-cd__step', { 'is-done': phase > i, 'is-current': phase === i, 'is-disabled': phase < 0 }]"><span class="sos-cd__step-num">{{ phase > i ? '✓' : i+1 }}</span><span>{{ s }}</span></div>
      </div>
      <p class="sos-cd__context"><i class="bi bi-info-circle" aria-hidden="true"></i> {{ instruction }}</p>
    </header>

    <div class="sos-cd__stats" aria-label="Resumo da compra">
      <div class="sos-cd__stat sos-cd__stat--amount"><span>Valor total da NF</span><strong>{{ valor }}</strong><small>Valores e abatimentos detalhados na seção financeira</small></div>
      <div class="sos-cd__stat"><span>Produtos</span><strong>{{ itens }}</strong><small>Quantidade e conferência originais</small></div>
      <div class="sos-cd__stat"><span>Documentos</span><strong>{{ anexos }}</strong><small>Anexos e comprovantes da compra</small></div>
      <div class="sos-cd__stat"><span>Entrada</span><strong>{{ entrada || '—' }}</strong><small>Emissão: {{ emissao || '—' }}</small></div>
    </div>

    <div v-if="alerts.length" class="sos-cd__notices" aria-label="Avisos da compra">
      <p v-for="(a,i) in alerts" :key="i" :class="['sos-cd__notice',{'sos-cd__notice--danger':a.danger}]"><i class="bi bi-info-circle" aria-hidden="true"></i>{{ a.label }}</p>
    </div>

    <div class="sos-cd__nav-head"><div><p class="sos-cd__eyebrow">WORKSPACE DA COMPRA</p><h2>Detalhes e operações</h2><p>Os formulários abaixo continuam utilizando as validações e permissões originais do Laravel.</p></div><div class="sos-cd__nav-tools"><button type="button" class="sos-cd__button sos-cd__button--outline" :aria-pressed="focusMode" @click="toggleFocus"><i class="bi bi-arrows-collapse" aria-hidden="true"></i>{{ focusMode ? 'Espaçamento normal' : 'Visão compacta' }}</button><button class="sos-cd__button sos-cd__button--outline sos-cd__mobile-only" type="button" :aria-expanded="navOpen" aria-controls="sos-cd-section-nav" @click="navOpen=!navOpen"><i class="bi bi-list" aria-hidden="true"></i> Seções</button></div></div>
    <nav id="sos-cd-section-nav" :class="['sos-cd__navigation',{'sos-cd__navigation--open':navOpen}]" aria-label="Navegação da compra">
      <button v-for="sec in sections" :key="sec.key" type="button" :class="['sos-cd__nav-button',{'is-active':activeSection===sec.key}]" :aria-current="activeSection===sec.key ? 'location':undefined" @click="openSection(sec.key)"><i :class="['bi',sec.icon]" aria-hidden="true"></i><span>{{ sec.label }}</span><i class="bi bi-arrow-down-right" aria-hidden="true"></i></button>
    </nav>
    <p class="sos-cd__section-hint">Navegue pelas seções. Conferência, aprovação, estorno, documentos e contas permanecem nas áreas operacionais abaixo.</p>
  </div>
</template>
