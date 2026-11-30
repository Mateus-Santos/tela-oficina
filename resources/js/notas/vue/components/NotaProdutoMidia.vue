<script setup>
import { ref, watch } from 'vue';
const props = defineProps({
    imagemUrl: { type: String, default: '' },
    descricao: { type: String, default: '' },
    servico: { type: Boolean, default: false },
    pequeno: { type: Boolean, default: false },
});
const falhaImagem = ref(false);
watch(() => props.imagemUrl, () => { falhaImagem.value = false; });
</script>
<template>
    <div class="sos-note-product__media" :class="{'sos-note-product__media--small': pequeno}">
        <img v-if="!servico && imagemUrl && !falhaImagem"
            :src="imagemUrl" :alt="descricao || 'Imagem do produto'"
            loading="lazy" decoding="async" @error="falhaImagem=true" />
        <i v-else aria-hidden="true" :class="['bi', servico ? 'bi-tools' : 'bi-box-seam']" />
    </div>
</template>
