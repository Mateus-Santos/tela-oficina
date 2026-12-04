<script setup>
// SOS_POPUP_JS_V3 — abertura com foco após o primeiro quadro.
import { watch, nextTick, ref, onBeforeUnmount } from 'vue';
const props = defineProps({ open: Boolean, title: { type: String, default: 'Detalhes' }, subtitle: { type: String, default: '' }, wide: Boolean }); // SOS_SHOW_V6_HEADER
const emit = defineEmits(['close']);
const dialog = ref(null);
let trigger = null;
let focusFrame = 0;
let focusGeneration = 0;
const onClose = () => emit('close');
const onBackdrop = (event) => { if (event.target === dialog.value) emit('close'); };
watch(() => props.open, async value => {
    const generation = ++focusGeneration;
    cancelAnimationFrame(focusFrame);
    if (value) trigger = document.activeElement;
    await nextTick();
    if (generation !== focusGeneration) return;
    if (value && dialog.value && !dialog.value.open) {
        // Abrir na primeira atualização e não forçar layout com focus() nela.
        dialog.value.showModal();
        focusFrame = requestAnimationFrame(() => {
            if (props.open && dialog.value?.open) {
                dialog.value.querySelector('.sos-icon-button')?.focus({ preventScroll: true });
            }
        });
    }
    if (!value && dialog.value?.open) dialog.value.close();
    if (!value && trigger?.isConnected) {
        trigger.focus();
        trigger = null;
    }
}, { immediate: true, flush: 'post' });
onBeforeUnmount(() => {
    ++focusGeneration;
    cancelAnimationFrame(focusFrame);
    if (dialog.value?.open) dialog.value.close();
});
</script>
<template>
    <dialog ref="dialog" class="sos-modal" :class="{ 'sos-modal--wide': wide }" :aria-label="title" @cancel.prevent="onClose" @click="onBackdrop" @close="onClose">
        <div class="sos-modal__head">
            <div class="sos-modal__title-group">
                <span class="sos-label">S.O.S MECÂNICA · CENTRAL</span>
                <h2>{{ title }}</h2>
                <p v-if="subtitle" class="sos-modal__creation-date" role="note"><i class="bi bi-calendar-event" aria-hidden="true"/> {{ subtitle }}</p>
            </div>
            <button type="button" class="sos-icon-button" aria-label="Fechar janela" @click="emit('close')"><i class="bi bi-x-lg"/></button>
        </div>
        <div class="sos-modal__body"><slot/></div>
    </dialog>
</template>

<style scoped>
/* SOS_SHOW_V6_HEADER — data de criacao, imediatamente abaixo de Nota #ID */
.sos-modal__title-group { min-width: 0; }
.sos-modal__creation-date { display:flex; align-items:center; gap:.4rem; margin:.3rem 0 0; color:#405a75; font-size:.82rem; line-height:1.4; font-weight:600; }
.sos-modal__creation-date i { color:#245f9a; }
</style>
