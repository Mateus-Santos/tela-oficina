<script setup>
import { computed, ref } from 'vue';
import { centavos, dinheiro, totalCronograma, valoresCronogramaValidos, podeArquivar } from './s01s02-preview.mjs';

const props = defineProps({ config: { type: Object, required: true } });
const c = props.config;
const aba = ref(c.acaoAnterior === 'reprogramar' ? 'parcelas' : 'valor');
const novoValor = ref(String(c.novoValor ?? c.total));
const motivoValor = ref(String(c.motivoValor ?? ''));
const motivoParcelas = ref(String(c.motivoParcelas ?? ''));
const parcelas = ref((c.parcelas || []).map(p => ({ ...p, valor: String(p.valor), remover: Boolean(p.remover) && podeArquivar(p) })));
const novas = ref((c.novas || []).map(p => ({ valor: String(p.valor ?? ''), data_vencimento: String(p.data_vencimento ?? '') })));
const enviando = ref(false);
const erroLocal = ref('');
const cancelada = c.status === 'cancelada';
const debito = c.tipo === 'pagar';

const total = centavos(c.total);
const liquidado = centavos(c.liquidado);
const valorProposto = computed(() => centavos(novoValor.value));
const saldoNovo = computed(() => valorProposto.value - liquidado);
const diferencaValor = computed(() => valorProposto.value - total);
const valorValido = computed(() => Number.isSafeInteger(valorProposto.value) && valorProposto.value > 0 && valorProposto.value >= liquidado);
const linhasAtivas = computed(() => [...parcelas.value.filter(p => !p.remover), ...novas.value]);
const totalProgramado = computed(() => totalCronograma(parcelas.value, novas.value));
const somaValida = computed(() => Number.isSafeInteger(totalProgramado.value) && totalProgramado.value === total && linhasAtivas.value.length >= 1 && linhasAtivas.value.length <= 120);
const dadosValidos = computed(() => valoresCronogramaValidos(parcelas.value, novas.value, c.dataMinima, total));
const campoErrors = c.errors || {};
const mensagens = computed(() => Object.values(campoErrors).flat().filter(Boolean));

function adicionar() {
  if (linhasAtivas.value.length >= 120) { erroLocal.value = 'O limite é 120 parcelas ativas.'; return; }
  const ultima = linhasAtivas.value.at(-1);
  novas.value.push({ valor:'', data_vencimento: ultima?.data_vencimento || c.dataMinima });
  erroLocal.value = '';
}
function removerNova(indice) { novas.value.splice(indice, 1); erroLocal.value = ''; }
function enviarValor(evento) {
  erroLocal.value = '';
  if (!valorValido.value || motivoValor.value.trim().length < 10 || motivoValor.value.trim().length > 500) {
    evento.preventDefault();
    erroLocal.value = 'Informe um total maior ou igual ao liquidado e uma justificativa de 10 a 500 caracteres.';
    return;
  }
  if (!window.confirm(`Confirmar reajuste de ${dinheiro(total)} para ${dinheiro(valorProposto.value)}? A alteração será registrada na auditoria.`)) {
    evento.preventDefault(); return;
  }
  if (enviando.value) { evento.preventDefault(); return; }
  enviando.value = true;
}
function enviarParcelas(evento) {
  erroLocal.value = '';
  if (!dadosValidos.value || motivoParcelas.value.trim().length < 5 || motivoParcelas.value.trim().length > 500) {
    evento.preventDefault();
    erroLocal.value = 'Confira os vencimentos, a soma do cronograma e a justificativa de 5 a 500 caracteres.';
    return;
  }
  if (!window.confirm(`Confirmar reprogramação de ${linhasAtivas.value.length} parcela(s), totalizando ${dinheiro(totalProgramado.value)}?`)) {
    evento.preventDefault(); return;
  }
  if (enviando.value) { evento.preventDefault(); return; }
  enviando.value = true;
}
</script>

<template>
  <div class="sos-socios-s12__app">
    <div class="sos-socios-s12__summary" aria-label="Resumo financeiro da dívida">
      <div><small>Total atual</small><strong>{{ dinheiro(total) }}</strong></div>
      <div><small>{{ debito ? 'Já pago' : 'Já recebido' }}</small><strong>{{ dinheiro(liquidado) }}</strong></div>
      <div><small>Saldo a organizar</small><strong>{{ dinheiro(total - liquidado) }}</strong></div>
      <div><small>Situação</small><strong class="sos-socios-s12__status">{{ String(c.status).replaceAll('_', ' ') }}</strong></div>
    </div>

    <nav class="sos-socios-s12__tabs" aria-label="Escolha uma operação financeira">
      <button type="button" :class="{ 'is-active': aba === 'valor' }" :aria-current="aba === 'valor' ? 'page' : undefined" @click="aba = 'valor'; erroLocal = ''">1. Reajustar valor total</button>
      <button type="button" :class="{ 'is-active': aba === 'parcelas' }" :aria-current="aba === 'parcelas' ? 'page' : undefined" @click="aba = 'parcelas'; erroLocal = ''">2. Reprogramar parcelas</button>
    </nav>

    <div v-if="mensagens.length" class="alert alert-danger" role="alert">
      <strong>O Laravel identificou problemas no envio:</strong>
      <ul class="mb-0"><li v-for="(mensagem, indice) in mensagens" :key="indice">{{ mensagem }}</li></ul>
    </div>
    <div v-if="erroLocal" class="alert alert-warning" role="alert">{{ erroLocal }}</div>
    <div v-if="cancelada" class="alert alert-warning" role="status">Esta conta está cancelada e não pode ser renegociada.</div>

    <form v-show="aba === 'valor' && !cancelada" :action="c.rotas.valor" method="POST" class="sos-socios-s12__form" @submit="enviarValor">
      <input type="hidden" name="_token" :value="c.csrf"><input type="hidden" name="_method" value="PATCH"><input type="hidden" name="feux_acao" value="reajustar">
      <div class="sos-socios-s12__formtitle"><div><h3>Reajustar valor da dívida</h3><p>O backend distribui a diferença sem alterar pagamentos ou recebimentos registrados.</p></div><span class="sos-socios-s12__step">S01</span></div>
      <div class="sos-socios-s12__formgrid">
        <div><label class="form-label" for="s12-total">Novo valor total (R$)</label><input id="s12-total" v-model="novoValor" name="novo_valor_total" class="form-control" type="number" step="0.01" min="0.01" required aria-describedby="s12-resumo-valor"></div>
        <div><label class="form-label" for="s12-motivo-valor">Justificativa da alteração</label><textarea id="s12-motivo-valor" v-model="motivoValor" name="motivo" class="form-control" rows="2" minlength="10" maxlength="500" required placeholder="Descreva o motivo (mínimo 10 caracteres)"></textarea></div>
      </div>
      <div id="s12-resumo-valor" class="sos-socios-s12__preview" aria-live="polite">
        <div><small>Total anterior</small><strong>{{ dinheiro(total) }}</strong></div>
        <div><small>Novo total</small><strong>{{ dinheiro(valorProposto) }}</strong></div>
        <div><small>Diferença</small><strong :class="{ 'sos-socios-s12__negative': diferencaValor < 0 }">{{ diferencaValor >= 0 ? '+' : '−' }} {{ dinheiro(Math.abs(diferencaValor)) }}</strong></div>
        <div><small>Saldo previsto após o reajuste</small><strong>{{ dinheiro(saldoNovo) }}</strong></div>
      </div>
      <p v-if="!valorValido" class="sos-socios-s12__warning" role="status">O novo total deve ser positivo e não pode ser inferior a {{ dinheiro(liquidado) }} já liquidados.</p>
      <div class="sos-socios-s12__footer"><span>Prévia informativa; a confirmação e a auditoria são feitas pelo Laravel.</span><button type="submit" class="btn btn-primary" :disabled="enviando || !valorValido">{{ enviando ? 'Enviando…' : 'Confirmar reajuste' }}</button></div>
    </form>

    <form v-show="aba === 'parcelas' && !cancelada" :action="c.rotas.parcelas" method="POST" class="sos-socios-s12__form" @submit="enviarParcelas">
      <input type="hidden" name="_token" :value="c.csrf"><input type="hidden" name="_method" value="PATCH"><input type="hidden" name="feux_acao" value="reprogramar">
      <div class="sos-socios-s12__formtitle"><div><h3>Editor flexível de parcelas</h3><p>Altere valores e vencimentos, inclua parcelas ou solicite arquivamento quando não houver movimentação financeira.</p></div><span class="sos-socios-s12__step">S02</span></div>
      <div class="sos-socios-s12__parcelas" aria-label="Cronograma proposto">
        <div v-for="(parcela, indice) in parcelas" :key="parcela.id" class="sos-socios-s12__parcela" :class="{ 'is-archived': parcela.remover }">
          <div class="sos-socios-s12__parcela-title"><strong>Parcela #{{ parcela.numero }}</strong><span>{{ parcela.tem_historico ? 'Com histórico financeiro' : 'Sem movimentações' }}</span></div>
          <input type="hidden" :name="`parcelas[${indice}][id]`" :value="parcela.id">
          <input type="hidden" :name="`parcelas[${indice}][remover]`" :value="parcela.remover ? '1' : '0'">
          <label class="form-label">Valor (R$)<input v-model="parcela.valor" class="form-control" type="number" step="0.01" min="0" required :name="`parcelas[${indice}][valor]`" :disabled="false"></label>
          <label class="form-label">Vencimento<input v-model="parcela.data_vencimento" class="form-control" type="date" :min="c.dataMinima" required :name="`parcelas[${indice}][data_vencimento]`"></label>
          <div class="sos-socios-s12__parcela-side"><small>Liquidado: {{ dinheiro(centavos(parcela.liquidado)) }}</small><label class="sos-socios-s12__archive"><input v-model="parcela.remover" type="checkbox" :disabled="!podeArquivar(parcela)" :aria-label="`Arquivar parcela ${parcela.numero}`"> Arquivar</label></div>
          <small v-if="parcela.tem_historico" class="sos-socios-s12__hint">Com pagamentos/recebimentos, inclusive estornados: não é permitido arquivar.</small>
          <small v-else-if="parcela.remover" class="sos-socios-s12__hint">Esta parcela será arquivada, sem excluir seu registro.</small>
        </div>
        <div v-for="(parcela, indice) in novas" :key="`nova-${indice}`" class="sos-socios-s12__parcela sos-socios-s12__parcela--new">
          <div class="sos-socios-s12__parcela-title"><strong>Nova parcela {{ indice + 1 }}</strong><span>Inclusão</span></div>
          <label class="form-label">Valor (R$)<input v-model="parcela.valor" :name="`novas_parcelas[${indice}][valor]`" class="form-control" type="number" min="0.01" step="0.01" required></label>
          <label class="form-label">Vencimento<input v-model="parcela.data_vencimento" :name="`novas_parcelas[${indice}][data_vencimento]`" class="form-control" type="date" :min="c.dataMinima" required></label>
          <div class="sos-socios-s12__parcela-side"><button type="button" class="btn btn-outline-danger" @click="removerNova(indice)">Remover nova</button></div>
        </div>
      </div>
      <button type="button" class="btn btn-outline-primary sos-socios-s12__add" :disabled="linhasAtivas.length >= 120" @click="adicionar">+ Adicionar parcela</button>
      <div class="sos-socios-s12__preview" aria-live="polite">
        <div><small>Total da dívida</small><strong>{{ dinheiro(total) }}</strong></div>
        <div><small>Soma do novo cronograma</small><strong>{{ dinheiro(totalProgramado) }}</strong></div>
        <div><small>Diferença</small><strong :class="{ 'sos-socios-s12__negative': !somaValida }">{{ dinheiro(totalProgramado - total) }}</strong></div>
        <div><small>Parcelas ativas previstas</small><strong>{{ linhasAtivas.length }}</strong></div>
      </div>
      <p v-if="!dadosValidos" class="sos-socios-s12__warning" role="status">A soma deve corresponder ao total da dívida; cada parcela precisa respeitar o liquidado e a data mínima de {{ c.dataMinima }}.</p>
      <div class="sos-socios-s12__reason"><label class="form-label" for="s12-motivo-parcelas">Justificativa da reprogramação</label><textarea id="s12-motivo-parcelas" v-model="motivoParcelas" name="motivo" class="form-control" rows="2" minlength="5" maxlength="500" required placeholder="Informe o motivo (mínimo 5 caracteres)"></textarea></div>
      <div class="sos-socios-s12__footer"><span>Sem excluir lançamentos antigos. O Laravel revalida os valores e registra a operação.</span><button type="submit" class="btn btn-primary" :disabled="enviando || !dadosValidos">{{ enviando ? 'Enviando…' : 'Confirmar reprogramação' }}</button></div>
    </form>
    <div class="sos-socios-s12__history-link"><a :href="debito ? '#socios-pagamentos' : '#socios-historico-receber'">Consultar pagamentos, recebimentos e estornos já registrados</a><small>O histórico detalhado de renegociações S01/S02 depende de exposição de leitura pelo backend; não é inventado pela interface.</small></div>
  </div>
</template>
