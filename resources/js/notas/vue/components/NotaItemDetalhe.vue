<script setup>
import { computed } from 'vue';
import NotaProdutoMidia from './NotaProdutoMidia.vue';
const props = defineProps({
    item: { type: Object, required: true },
    money: { type: Function, required: true },
    numbers: { type: Function, required: true },
});
const servico = computed(() => props.item.itemable_type?.endsWith('OrdemServico') ?? false);
// SOS_SHOW_V4B: aviso sobre o estoque; ajuste é sempre feito na rota Laravel oficial.
const estoqueInformado = computed(() => !servico.value && props.item.estoque_atual !== null && props.item.estoque_atual !== undefined);
const insuficiente = computed(() => estoqueInformado.value && Number(props.item.estoque_atual) < Number(props.item.quantidade || 0));
const baixo = computed(() => estoqueInformado.value && props.item.estoque_minimo !== null && props.item.estoque_minimo !== undefined && Number(props.item.estoque_minimo) > 0 && Number(props.item.estoque_atual) <= Number(props.item.estoque_minimo));
</script>
<template>
    <article class="sos-note-product">
        <NotaProdutoMidia :imagem-url="item.imagem_url || ''"
            :descricao="item.descricao || ''" :servico="servico" />
        <div class="sos-note-product__content">
            <span class="sos-note-product__kind">{{ servico ? `Ordem de serviço #${item.itemable_id}` : 'Peça' }}</span>
            <strong class="sos-note-product__name">{{ item.descricao || 'Item sem descrição' }}</strong>
            <dl v-if="!servico && (item.marca || item.codigo || item.codigo_fabricante || item.codigo_barras)" class="sos-note-product__metadata">
                <div v-if="item.marca"><dt>Marca</dt><dd>{{ item.marca }}</dd></div>
                <div v-if="item.codigo"><dt>Código</dt><dd>{{ item.codigo }}</dd></div>
                <div v-if="item.codigo_fabricante"><dt>Ref. fabricante</dt><dd>{{ item.codigo_fabricante }}</dd></div>
                <div v-if="item.codigo_barras"><dt>Cód. barras</dt><dd>{{ item.codigo_barras }}</dd></div>
            </dl>
            <p class="sos-note-product__calculation">
                {{ item.quantidade }} × {{ money(item.valor_unitario) }}
                <span v-if="Number(item.desconto) > 0"> · desconto {{ money(item.desconto) }}</span>
            </p>
            <p v-if="!servico && item.estoque_atual !== null && item.estoque_atual !== undefined" class="sos-note-product__stock">
                Estoque atual: <strong>{{ numbers(item.estoque_atual) }}</strong>
                <span v-if="item.estoque_minimo !== null && item.estoque_minimo !== undefined"> · mínimo {{ numbers(item.estoque_minimo) }}</span>
            </p>
            <div v-if="(insuficiente || baixo) && item.ajuste_estoque_url" class="sos-show-stock-alert" role="note">
                <span><i class="bi bi-exclamation-triangle" aria-hidden="true"/> {{ insuficiente ? 'Estoque insuficiente para esta Nota' : 'Estoque baixo' }}</span>
                <a :href="item.ajuste_estoque_url" class="sos-show-stock-alert__link" target="_blank" rel="noopener noreferrer"><i class="bi bi-box-arrow-up-right" aria-hidden="true"/> Ajustar estoque</a>
            </div>
            <p v-if="Number(item.garantia_dias) > 0" class="sos-detail__guarantee">Garantia: {{ item.garantia_dias }} dia(s)</p>
        </div>
        <strong class="sos-note-product__total">{{ money(item.valor_total) }}</strong>
    </article>
</template>
