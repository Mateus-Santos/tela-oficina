<script setup>
import { ref, computed } from 'vue';
const props=defineProps({contract:{type:Object,required:true}});
const tab=ref('etapas');
const c=props.contract;
const approved=computed(()=>c.status==='aprovada');
const phase=computed(()=>approved.value?'Aprovada':'Em conferência');
const approvalText=computed(()=>approved.value
  ? 'A aprovação foi registrada. As operações de estoque e financeiro são independentes.'
  : c.canReviewApproval
    ? 'O sistema disponibiliza a aprovação. Revise os itens e utilize o modal oficial antes de confirmar.'
    : 'A aprovação ainda não está disponível nos controles atuais. Conclua e salve a conferência quando necessário.');
function go(node) {
  if (!node?.isConnected || node.closest('[hidden], [inert]')) return;
  // Foco fica na propria regiao informativa, nunca em botoes de operacao.
  // Em secoes sem ancora nativa, somente adicionamos tabindex de navegacao.
  if (!node.hasAttribute('tabindex')) node.setAttribute('tabindex','-1');
  node.scrollIntoView({behavior:window.matchMedia?.('(prefers-reduced-motion: reduce)').matches?'auto':'smooth',block:'start'});
  node.focus({preventScroll:true});
}
function goApproval(){
  // NUNCA clica, submete ou altera o controle de aprovacao.
  // Somente navega para as operacoes que Laravel autorizou.
  go(c.actionsAnchor);
}
function goStock(){go(c.stockSection);}
function goFinance(){go(c.financeSection);}
function goItems(){go(c.itemsAnchor);}
function goDocs(){go(c.docsAnchor);}
function goReturns(){go(document.getElementById('devolucoes-compra-titulo'));}
const steps=computed(()=>[
  {id:'cadastro',title:'Compra cadastrada',detail:'Identificação e nota fiscal registradas',complete:true,current:false},
  {id:'conferencia',title:'Conferência de mercadorias',detail:approved.value?'Conferência anterior à aprovação':'Recebimento e divergências',complete:approved.value,current:!approved.value},
  {id:'aprovacao',title:'Aprovação da compra',detail:approved.value?'Aprovada pelo processo oficial':'Controle disponível conforme regras Laravel',complete:approved.value,current:false},
  {id:'integracoes',title:'Estoque e financeiro',detail:approved.value?'Operações independentes, conforme necessidade':'Disponíveis após aprovação, conforme regras',complete:false,current:approved.value},
]);
</script>

<template>
  <section class="sos-ca" data-feux-aprovacao-workspace aria-label="Painel de aprovação e integrações da compra">
    <header class="sos-ca__hero">
      <div class="sos-ca__hero-copy">
        <div class="sos-ca__eyebrow"><i class="bi bi-diagram-3" aria-hidden="true"></i> SOS MECÂNICA · FLUXO OPERACIONAL</div>
        <div class="sos-ca__hero-top"><div><h2>Decisão e integrações</h2><p>{{ c.numero }} · Nota fiscal {{ c.nf }}</p></div><span class="sos-ca__pill" :class="{'sos-ca__pill--approved':approved}">{{ phase }}</span></div>
        <p class="sos-ca__intro">Acompanhe a etapa atual e encontre as operações oficiais, sem misturar aprovação, entrada de mercadorias e geração de contas.</p>
        <div class="sos-ca__hero-bottom"><div><span>Valor original da compra</span><strong>{{c.total}}</strong></div><div><span>Data de entrada</span><strong>{{c.entradaData}}</strong></div></div>
      </div>
      <div class="sos-ca__hero-visual" aria-hidden="true"><i class="bi bi-clipboard2-check"></i><span>{{approved?'COMPRA APROVADA':'RECEBIMENTO'}}</span></div>
    </header>
    <div class="sos-ca__switch" role="group" aria-label="Visualização do fluxo de compra">
      <button type="button" :aria-pressed="tab==='etapas'" @click="tab='etapas'"><i class="bi bi-list-check" aria-hidden="true"></i> Etapas da compra</button>
      <button type="button" :aria-pressed="tab==='integracoes'" @click="tab='integracoes'"><i class="bi bi-boxes" aria-hidden="true"></i> Estoque e financeiro</button>
    </div>
    <div v-if="tab==='etapas'" class="sos-ca__content">
      <div class="sos-ca__section-heading"><div><p>VISÃO DO PROCESSO</p><h3>Da conferência à conclusão</h3></div><span>Conforme os controles atuais do Laravel</span></div>
      <ol class="sos-ca__timeline">
        <li v-for="(step,index) in steps" :key="step.id" :class="{'is-complete':step.complete,'is-current':step.current}">
          <span class="sos-ca__index">{{step.complete?'✓':index+1}}</span>
          <div><strong>{{step.title}}</strong><p>{{step.detail}}</p></div>
          <span class="sos-ca__step-status">{{step.complete?'Etapa anterior':step.current?'Etapa atual':'Acompanhar'}}</span>
        </li>
      </ol>
      <div class="sos-ca__decision"><div class="sos-ca__decision-icon"><i class="bi bi-shield-check" aria-hidden="true"></i></div><div><h4>{{approved?'Aprovação concluída':'Próximo passo: revisar conferência'}}</h4><p>{{approvalText}}</p><small>Este painel não aprova nem movimenta valores. A validação continua no servidor.</small></div><button type="button" @click="approved?goStock():goApproval()">{{approved?'Ver integrações':'Ir às ações originais'}} <i class="bi bi-arrow-right" aria-hidden="true"></i></button></div>
    </div>
    <div v-else class="sos-ca__content">
      <div class="sos-ca__section-heading"><div><p>OPERAÇÕES INDEPENDENTES</p><h3>Acompanhar integrações</h3></div><span>Indicadores informados pela tela Laravel</span></div>
      <div class="sos-ca__integrations">
        <article class="sos-ca__integration"><div class="sos-ca__integration-top"><div class="sos-ca__integration-icon"><i class="bi bi-box-seam" aria-hidden="true"></i></div><span>{{approved?'Disponível conforme regras':'Após aprovação'}}</span></div><h4>Movimentação de estoque</h4><p>Recebimentos aceitos e estornos são processados pelos formulários originais. O painel não movimenta produtos.</p><div class="sos-ca__state"><span>Indicador exibido</span><strong>{{approved?c.stock:'Pendente de aprovação'}}</strong></div><button v-if="approved" type="button" @click="goStock">Ir à seção de estoque</button><small v-else>Seção disponível conforme o status e as regras do Laravel.</small></article>
        <article class="sos-ca__integration"><div class="sos-ca__integration-top"><div class="sos-ca__integration-icon"><i class="bi bi-wallet2" aria-hidden="true"></i></div><span>{{approved?'Disponível conforme regras':'Após aprovação'}}</span></div><h4>Conta a pagar</h4><p>A existência de vínculo não comprova pagamento. Parcelas e conciliação continuam sob as regras do Laravel.</p><div class="sos-ca__state"><span>Indicador exibido</span><strong>{{approved?c.financial:'Pendente de aprovação'}}</strong></div><button v-if="approved" type="button" @click="goFinance">Ir à seção financeira</button><small v-else>Seção disponível conforme o status e as regras do Laravel.</small></article>
      </div>
    </div>
    <footer class="sos-ca__footer"><div><strong>Acesso rápido</strong><small>Navegue para os controles autorizados na tela</small></div><div class="sos-ca__quick"><button type="button" @click="goItems">Produtos</button><button type="button" @click="goDocs">Anexos</button><button v-if="c.hasReturns" type="button" @click="goReturns">Devoluções</button><button type="button" @click="goApproval">Operações</button></div></footer>
    <p class="sos-ca__disclaimer"><i class="bi bi-info-circle" aria-hidden="true"></i> Os estados apresentados são informativos e não substituem autorização, conferência, aprovação, contabilização, conciliação ou validação de estoque feitas pelo Laravel.</p>
  </section>
</template>
