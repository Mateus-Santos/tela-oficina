<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';
const props=defineProps({
  form:{type:Object,required:true},lines:{type:Array,required:true},
  heading:{type:String,default:''},nfText:{type:String,default:''},
  canApprove:{type:Boolean,default:false},
});
const search=ref('');
const view=ref('todos');
const snapshot=ref([]);
const selectedId=ref('');
let frame=0;
const texto=node=>(node?.value||'').trim();
function rawNumber(node) {
  const value=texto(node);
  if (!value) return null;
  const n=Number(value);
  return Number.isFinite(n) && n>=0 ? n : null;
}
function read() {
  snapshot.value=props.lines.map(line=>{
    const received=rawNumber(line.qty);
    const damaged=rawNumber(line.damaged);
    const accepted=rawNumber(line.accepted);
    const reason=texto(line.reason);
    const filled=received!==null;
    // Classificacao meramente visual. Laravel decide se a divergencia e valida.
    const attention=filled && (
      Math.abs(received-line.expected)>0.0001 ||
      (damaged!==null && damaged>0) ||
      (accepted!==null && Math.abs(received-accepted)>0.0001)
    );
    const missingReason=attention && reason.length<5;
    return {
      id:line.id, name:line.name, description:line.description,
      expected:line.expected, received, damaged, accepted,
      filled, attention, missingReason,
      status:!filled?'pendente':attention?'revisar':'preenchido',
    };
  });
}
function schedule(){ if (frame) return; frame=window.requestAnimationFrame(()=>{frame=0;read();}); }
function count(status){return snapshot.value.filter(x=>x.status===status).length;}
const filled=computed(()=>snapshot.value.filter(x=>x.filled).length);
const pending=computed(()=>snapshot.value.length-filled.value);
const review=computed(()=>snapshot.value.filter(x=>x.attention).length);
const missingReasons=computed(()=>snapshot.value.filter(x=>x.missingReason).length);
const pct=computed(()=>Math.round(100*filled.value/Math.max(1,props.lines.length)));
const filtered=computed(()=>snapshot.value.filter(x=>{
  if(view.value==='pendentes' && x.filled)return false;
  if(view.value==='revisar' && !x.attention)return false;
  const q=search.value.trim().toLocaleLowerCase('pt-BR');
  return !q || `${x.name} ${x.description} ${x.id}`.toLocaleLowerCase('pt-BR').includes(q);
}));
function goTo(item){
  const line=props.lines.find(x=>x.id===item.id);
  if(!line)return;
  selectedId.value=item.id;
  // O foco fica no input Laravel que sera efetivamente enviado.
  line.qty.focus({preventScroll:true});
  line.row.scrollIntoView({behavior:window.matchMedia?.('(prefers-reduced-motion: reduce)').matches?'auto':'smooth',block:'center'});
}
function openNative() {
  const anchor=document.getElementById('feux-compra-g14-itens');
  anchor?.scrollIntoView({behavior:'smooth',block:'start'});
  props.lines[0]?.qty?.focus({preventScroll:true});
}
function openActions() {
  document.getElementById('feux-compra-g14-acoes')?.scrollIntoView({behavior:'smooth',block:'start'});
}
function changeView(mode){view.value=mode;}
onMounted(()=>{
  props.form.addEventListener('input',schedule,{passive:true});
  props.form.addEventListener('change',schedule,{passive:true});
  read();
});
onUnmounted(()=>{
  if(frame)window.cancelAnimationFrame(frame);
  props.form.removeEventListener('input',schedule);
  props.form.removeEventListener('change',schedule);
});
</script>

<template>
  <section class="sos-ce" data-feux-estacao-conferencia aria-label="Estação de conferência da compra">
    <header class="sos-ce__hero">
      <div class="sos-ce__heading">
        <div><p class="sos-ce__eyebrow">SOS MECÂNICA · RECEBIMENTO DE MERCADORIAS</p><h2>Estação de conferência</h2><p>Confira item por item, identifique divergências e utilize o formulário oficial abaixo para registrar o recebimento.</p></div>
        <span class="sos-ce__label"><i class="bi bi-clipboard-check" aria-hidden="true"></i> Conferência em andamento</span>
      </div>
      <div class="sos-ce__progress-head"><span>Itens com quantidade recebida informada</span><strong>{{filled}} de {{lines.length}}</strong></div>
      <div class="sos-ce__progress" role="progressbar" :aria-valuenow="pct" aria-valuemin="0" aria-valuemax="100" aria-label="Progresso de preenchimento da conferência"><span :style="{width:pct+'%'}"></span></div>
      <div class="sos-ce__hero-actions"><button type="button" class="sos-ce__button sos-ce__button--primary" @click="openNative"><i class="bi bi-box-seam" aria-hidden="true"></i> Abrir conferência dos itens</button><button type="button" class="sos-ce__button sos-ce__button--outline" @click="openActions">Ver ações autorizadas</button></div>
    </header>
    <div class="sos-ce__stats" role="group" aria-label="Indicadores de preenchimento, sem validação de negócio">
      <article class="sos-ce__stat"><span>Total de itens</span><strong>{{lines.length}}</strong><small>Itens desta compra</small></article>
      <article class="sos-ce__stat"><span>A preencher</span><strong>{{pending}}</strong><small>Sem quantidade recebida</small></article>
      <article class="sos-ce__stat sos-ce__stat--attention"><span>Revisar recebimento</span><strong>{{review}}</strong><small>Diferenças visuais em relação à NF</small></article>
      <article class="sos-ce__stat"><span>Motivos a conferir</span><strong>{{missingReasons}}</strong><small>Possíveis justificativas insuficientes</small></article>
    </div>
    <div class="sos-ce__body">
      <div class="sos-ce__body-head"><div><p class="sos-ce__eyebrow sos-ce__eyebrow--dark">CONFERÊNCIA POR PRODUTO</p><h3>Revisar itens recebidos</h3><p>O resumo reage aos campos nativos, sem alterar quantidades ou valores.</p></div><div class="sos-ce__search"><label for="sos-ce-search">Localizar produto nesta compra</label><input id="sos-ce-search" v-model="search" type="search" placeholder="Nome, descrição ou ID" autocomplete="off"></div></div>
      <div class="sos-ce__filters" role="group" aria-label="Filtrar painel de conferência">
        <button type="button" :aria-pressed="view==='todos'" @click="changeView('todos')">Todos <span>{{lines.length}}</span></button>
        <button type="button" :aria-pressed="view==='pendentes'" @click="changeView('pendentes')">A preencher <span>{{pending}}</span></button>
        <button type="button" :aria-pressed="view==='revisar'" @click="changeView('revisar')">Revisar <span>{{review}}</span></button>
      </div>
      <div v-if="filtered.length" class="sos-ce__list" role="list">
        <div v-for="item in filtered" :key="item.id" class="sos-ce__item" role="listitem" :class="{'sos-ce__item--selected':selectedId===item.id}">
          <div class="sos-ce__item-left"><span :class="['sos-ce__status','sos-ce__status--'+item.status]">{{item.status==='pendente'?'A preencher':item.status==='revisar'?'Revisar':'Preenchido'}}</span><strong>{{item.name}}</strong><small>{{item.description || 'Item da compra'}}</small></div>
          <div class="sos-ce__quantities"><div><span>NF</span><strong>{{item.expected.toLocaleString('pt-BR',{maximumFractionDigits:3})}}</strong></div><div><span>Recebido</span><strong>{{item.received===null?'—':item.received.toLocaleString('pt-BR',{maximumFractionDigits:3})}}</strong></div></div>
          <button type="button" class="sos-ce__open" @click="goTo(item)"><i class="bi bi-arrow-down-right" aria-hidden="true"></i> Conferir no formulário</button>
        </div>
      </div>
      <p v-else class="sos-ce__empty" role="status">Nenhum item corresponde à pesquisa e ao filtro selecionados. Os campos originais continuam disponíveis abaixo.</p>
      <p class="sos-ce__notice"><i class="bi bi-shield-check" aria-hidden="true"></i> Indicadores informativos: a conferência definitiva, limites de aceite, divergências, justificativas, aprovação, estoque e financeiro continuam sob validação Laravel. Este painel não salva dados.</p>
      <div v-if="canApprove" class="sos-ce__approval"><i class="bi bi-check2-circle" aria-hidden="true"></i><p><strong>Aprovação disponível na tela original.</strong> O Laravel disponibilizou o controle de aprovação. Revise e salve a conferência, quando necessário, antes de aprovar.</p><button type="button" class="sos-ce__button sos-ce__button--secondary" @click="openActions">Ir às ações</button></div>
    </div>
  </section>
</template>
