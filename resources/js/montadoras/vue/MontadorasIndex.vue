<script setup>
import { computed, ref } from 'vue';
const props = defineProps({
  items: { type: Array, required: true },
  indexUrl: { type: String, required: true },
  createUrl: { type: String, required: true },
  veiculosUrl: { type: String, required: true },
  nome: { type: String, default: '' },
  total: { type: Number, required: true },
  filtered: { type: Boolean, default: false },
  success: { type: String, default: '' },
  error: { type: String, default: '' },
  csrf: { type: String, required: true },
});
const nomePesquisa = ref(props.nome);
const resumo = computed(() => `${props.total} ${props.total === 1 ? 'montadora encontrada' : 'montadoras encontradas'}`);
function confirmarExclusao(event) {
  if (!window.confirm('Tem certeza que deseja excluir esta Montadora?')) event.preventDefault();
}
</script>

<template>
  <section class="sos-montadoras" aria-label="Gestão de montadoras">
    <header class="sos-montadoras__header">
      <div>
        <p class="sos-montadoras__eyebrow">Cadastros automotivos</p>
        <h1>Montadoras</h1>
        <p>Consulte, cadastre e edite as montadoras dos modelos de veículos da oficina.</p>
      </div>
      <a :href="createUrl" class="btn btn-primary"><i class="bi bi-plus-lg" aria-hidden="true"></i> Nova montadora</a>
    </header>
    <div v-if="success" class="alert alert-success" role="status">{{ success }}</div>
    <div v-if="error" class="alert alert-danger" role="alert">{{ error }}</div>

    <form :action="indexUrl" method="GET" class="sos-montadoras__search" role="search">
      <label for="sos-montadoras-busca">Pesquisar montadora</label>
      <div class="sos-montadoras__search-row">
        <input id="sos-montadoras-busca" v-model="nomePesquisa" class="form-control" type="search" name="nome"
          maxlength="255" placeholder="Ex.: Chevrolet, Fiat, Toyota" autocomplete="off" />
        <button type="submit" class="btn btn-primary"><i class="bi bi-search" aria-hidden="true"></i> Pesquisar</button>
        <a :href="indexUrl" class="btn btn-outline-secondary">Limpar</a>
      </div>
    </form>

    <div class="sos-montadoras__summary" role="status">
      <span>{{ resumo }}</span>
      <span v-if="filtered" class="sos-montadoras__filter-chip">Resultado filtrado</span>
    </div>
    <div v-if="items.length === 0" class="alert alert-info" role="status">
      {{ filtered ? 'Nenhuma montadora encontrada com o filtro informado.' : 'Nenhuma montadora cadastrada até o momento.' }}
    </div>
    <template v-else>
      <div class="sos-montadoras__mobile d-lg-none" aria-label="Montadoras encontradas">
        <article v-for="item in items" :key="item.id" class="sos-montadoras__card">
          <span class="sos-montadoras__muted">Montadora #{{ item.id }}</span>
          <h2>{{ item.nome }}</h2>
          <div class="sos-montadoras__actions">
            <a :href="item.edit" class="btn btn-outline-primary" :aria-label="`Editar montadora ${item.nome}`">Editar</a>
            <form :action="item.destroy" method="POST" @submit="confirmarExclusao">
              <input type="hidden" name="_token" :value="csrf" />
              <input type="hidden" name="_method" value="DELETE" />
              <button type="submit" class="btn btn-outline-danger" :aria-label="`Excluir montadora ${item.nome}`">Excluir</button>
            </form>
          </div>
        </article>
      </div>
      <div class="table-responsive d-none d-lg-block">
        <table class="table table-hover align-middle sos-montadoras__table">
          <caption class="visually-hidden">Lista de montadoras cadastradas</caption>
          <thead><tr><th scope="col">ID</th><th scope="col">Montadora</th><th scope="col">Ações</th></tr></thead>
          <tbody>
            <tr v-for="item in items" :key="item.id">
              <th scope="row">{{ item.id }}</th>
              <td>{{ item.nome }}</td>
              <td>
                <div class="sos-montadoras__actions">
                  <a :href="item.edit" class="btn btn-outline-primary" :aria-label="`Editar montadora ${item.nome}`">Editar</a>
                  <form :action="item.destroy" method="POST" @submit="confirmarExclusao">
                    <input type="hidden" name="_token" :value="csrf" />
                    <input type="hidden" name="_method" value="DELETE" />
                    <button type="submit" class="btn btn-outline-danger" :aria-label="`Excluir montadora ${item.nome}`">Excluir</button>
                  </form>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </template>
    <footer class="sos-montadoras__footer">
      <p>Montadoras com veículos vinculados não podem ser excluídas. O Laravel confirma essa restrição.</p>
      <a :href="veiculosUrl">Ver veículos</a>
    </footer>
  </section>
</template>
