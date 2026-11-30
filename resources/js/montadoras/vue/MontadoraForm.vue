<script setup>
import { ref } from 'vue';
const props = defineProps({
  mode: { type: String, required: true, validator: v => ['create', 'edit'].includes(v) },
  action: { type: String, required: true },
  indexUrl: { type: String, required: true },
  initialName: { type: String, default: '' },
  csrf: { type: String, required: true },
  errors: { type: Array, default: () => [] },
});
const nome = ref(props.initialName);
const editando = props.mode === 'edit';
</script>

<template>
  <section class="sos-montadoras" aria-label="Formulário da montadora">
    <header class="sos-montadoras__header">
      <div>
        <p class="sos-montadoras__eyebrow">Cadastros automotivos</p>
        <h1>{{ editando ? 'Editar montadora' : 'Cadastrar montadora' }}</h1>
        <p>Informe o nome da montadora. O Laravel continuará verificando duplicidades.</p>
      </div>
    </header>
    <div v-if="errors.length" class="alert alert-danger" role="alert">
      <strong>Corrija os campos informados.</strong>
      <ul class="mb-0"><li v-for="(error, i) in errors" :key="i">{{ error }}</li></ul>
    </div>
    <form :action="action" method="POST" class="sos-montadoras__form">
      <input type="hidden" name="_token" :value="csrf" />
      <input v-if="editando" type="hidden" name="_method" value="PUT" />
      <div class="sos-montadoras__field">
        <label for="sos-montadora-nome">Nome da montadora <span aria-hidden="true">*</span></label>
        <input id="sos-montadora-nome" v-model="nome" class="form-control" type="text" name="nome"
          maxlength="255" autocomplete="organization" placeholder="Ex.: Chevrolet, Fiat, Toyota"
          :aria-invalid="errors.length ? 'true' : undefined" :aria-describedby="errors.length ? 'sos-montadoras-erros' : undefined"
          required />
        <span id="sos-montadoras-erros" class="sos-montadoras__muted">Campo obrigatório; máximo de 255 caracteres.</span>
      </div>
      <div class="sos-montadoras__actions sos-montadoras__actions--end">
        <a :href="indexUrl" class="btn btn-outline-secondary">Voltar</a>
        <button class="btn btn-primary" type="submit">{{ editando ? 'Salvar alterações' : 'Cadastrar montadora' }}</button>
      </div>
    </form>
  </section>
</template>
