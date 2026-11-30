<script setup>
import { ref, computed, watch } from 'vue';
const props = defineProps({
    item: { type: Object, required: true },
    money: { type: Function, required: true },
    numbers: { type: Function, required: true },
});
const falhaImagem = ref(false);
const servico = computed(() => props.item.itemable_type?.endsWith('OrdemServico') ?? false);
watch(() => props.item.imagem_url, () => { falhaImagem.value = false; });
</script>
<template>
    <article class="sos-note-product">
        <div class="sos-note-product__media">
            <img v-if="!servico && item.imagem_url && !falhaImagem"
                :src="item.imagem_url" :alt="item.descricao || 'Peça'"
                loading="lazy" decoding="async" @error="falhaImagem=true" />
            <i v-else aria-hidden="true" :class="['bi', servico ? 'bi-tools' : 'bi-box-seam']" />
        </div>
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
            <p v-if="Number(item.garantia_dias) > 0" class="sos-detail__guarantee">Garantia: {{ item.garantia_dias }} dia(s)</p>
        </div>
        <strong class="sos-note-product__total">{{ money(item.valor_total) }}</strong>
    </article>
</template>
