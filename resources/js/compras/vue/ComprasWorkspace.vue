<script setup>
import { computed, reactive, ref } from 'vue';
const props = defineProps({
    indexUrl: { type: String, required: true },
    createUrl: { type: String, required: true },
    filterAction: { type: String, required: true },
    filters: { type: Array, required: true },
    summaries: { type: Array, required: true },
    quickLinks: { type: Array, required: true },
    groups: { type: Array, required: true },
    pagination: { type: Array, required: true },
    notifications: { type: Array, required: true },
    empty: { type: String, default: 'Nenhuma compra encontrada' },
});
const search = ref('');
const layout = ref('cards');
const showAdvanced = ref(props.filters.some(x => x.name.startsWith('data_') && x.value));
const showFilters = ref(true);
const formValues = reactive(Object.fromEntries(props.filters.map(f => [f.name, f.value])));
const topFields = computed(() => props.filters.filter(f => !f.name.startsWith('data_')));
const advancedFields = computed(() => props.filters.filter(f => f.name.startsWith('data_')));
const listed = computed(() => props.groups.map(group => ({
    ...group,
    rows: group.rows.filter(row => {
        const needle = search.value.toLocaleLowerCase('pt-BR').trim();
        if (!needle) return true;
        return [row.id, row.nf, row.fornecedor, row.valor, row.status, row.estoque, row.financeiro]
            .some(x => String(x || '').toLocaleLowerCase('pt-BR').includes(needle));
    }),
})).filter(g => g.rows.length));
const visibleCount = computed(() => listed.value.reduce((sum, g) => sum + g.rows.length, 0));
const totalCount = computed(() => props.groups.reduce((sum, g) => sum + g.rows.length, 0));
function statusClass(status) {
    const s = String(status).toLowerCase();
    if (s.includes('aprovad')) return 'approved';
    if (s.includes('cancelad')) return 'cancelled';
    if (s.includes('confer')) return 'checking';
    if (s.includes('pend')) return 'pending';
    return 'neutral';
}
function confirmarExclusao(event, row) {
    if (!row.deleteAction || !window.confirm(`Tem certeza que deseja excluir a compra ${row.id}?`))
        event.preventDefault();
}
</script>

<template>
  <main class="sos-cw" data-feux-compras-app aria-labelledby="sos-cw-title">
    <header class="sos-cw__hero">
      <div>
        <span class="sos-cw__eyebrow"><i class="bi bi-grid-1x2" aria-hidden="true"></i> OPERAÇÃO / COMPRAS</span>
        <h1 id="sos-cw-title">Central de compras</h1>
        <p>Acompanhe compras, conferências e vínculos de estoque e financeiro em um só lugar.</p>
      </div>
      <a class="sos-cw__create" :href="createUrl"><i class="bi bi-plus-lg" aria-hidden="true"></i> Nova compra</a>
    </header>

    <div v-if="notifications.length" class="sos-cw__notifications" role="status" aria-live="polite"><p v-for="(message,i) in notifications" :key="i" :class="['sos-cw__notice', message.type === 'error' ? 'sos-cw__notice--error' : 'sos-cw__notice--success']">{{ message.text }}</p></div>
    <section class="sos-cw__metrics" aria-label="Indicadores das compras filtradas">
      <article v-for="(metric, i) in summaries" :key="i" class="sos-cw__metric">
        <span class="sos-cw__metric-icon" aria-hidden="true"><i :class="['bi', ['bi-box-seam','bi-cash-stack','bi-check2-circle','bi-hourglass-split'][i]]"></i></span>
        <div><span class="sos-cw__metric-label">{{ metric.label }}</span><strong>{{ metric.value }}</strong></div>
      </article>
    </section>

    <div class="sos-cw__body">
      <aside class="sos-cw__aside" aria-label="Filtrar compras">
        <div class="sos-cw__side-title"><h2>Refinar listagem</h2><button type="button" @click="showFilters = !showFilters" :aria-expanded="showFilters" aria-controls="sos-cw-filter-form"><i class="bi bi-sliders" aria-hidden="true"></i><span class="sos-cw__visually-hidden">Mostrar ou ocultar filtros</span></button></div>
        <form v-if="showFilters" id="sos-cw-filter-form" :action="filterAction" method="GET" class="sos-cw__filter-form">
          <div v-for="f in topFields" :key="f.name" class="sos-cw__field">
            <label :for="`sos-cw-${f.name}`">{{ f.label }}</label>
            <select v-if="f.type === 'select'" :id="`sos-cw-${f.name}`" v-model="formValues[f.name]" :name="f.name">
              <option v-for="o in f.options" :key="o.value" :value="o.value">{{ o.label }}</option>
            </select>
            <input v-else :id="`sos-cw-${f.name}`" v-model="formValues[f.name]" :type="f.type" :name="f.name" :placeholder="f.placeholder">
          </div>
          <button type="button" class="sos-cw__advanced-toggle" :aria-expanded="showAdvanced" aria-controls="sos-cw-dates" @click="showAdvanced = !showAdvanced">
            <i class="bi bi-calendar3" aria-hidden="true"></i> Período <i :class="['bi', showAdvanced ? 'bi-chevron-up' : 'bi-chevron-down']" aria-hidden="true"></i>
          </button>
          <div v-show="showAdvanced" id="sos-cw-dates" class="sos-cw__dates">
            <div v-for="f in advancedFields" :key="f.name" class="sos-cw__field">
              <label :for="`sos-cw-${f.name}`">{{ f.label }}</label>
              <input :id="`sos-cw-${f.name}`" v-model="formValues[f.name]" type="date" :name="f.name">
            </div>
          </div>
          <button type="submit" class="sos-cw__apply"><i class="bi bi-search" aria-hidden="true"></i> Aplicar filtros</button>
          <a :href="indexUrl" class="sos-cw__clear">Limpar todos</a>
        </form>
        <div class="sos-cw__side-note"><i class="bi bi-shield-check" aria-hidden="true"></i><span>Os dados, filtros e permissões continuam processados pelo Laravel.</span></div>
      </aside>

      <section class="sos-cw__results" aria-label="Resultados de compras">
        <div class="sos-cw__result-top">
          <div><span class="sos-cw__kicker">PAINEL OPERACIONAL</span><h2>Suas compras</h2><p>Pesquise, consulte e abra as ações disponíveis.</p></div>
          <div class="sos-cw__view-control" role="group" aria-label="Modo de exibição">
            <button type="button" :aria-pressed="layout === 'cards'" :class="{'is-active': layout === 'cards'}" @click="layout = 'cards'"><i class="bi bi-grid" aria-hidden="true"></i><span>Cartões</span></button>
            <button type="button" :aria-pressed="layout === 'list'" :class="{'is-active': layout === 'list'}" @click="layout = 'list'"><i class="bi bi-list-ul" aria-hidden="true"></i><span>Lista</span></button>
          </div>
        </div>
        <nav class="sos-cw__tabs" aria-label="Situação da compra">
          <a v-for="q in quickLinks" :key="q.href" :href="q.href" :aria-current="q.current ? 'page' : undefined" :class="{'is-active': q.current}">{{ q.label }}</a>
        </nav>
        <div class="sos-cw__toolbar">
          <label class="sos-cw__quick-search"><i class="bi bi-search" aria-hidden="true"></i><span class="sos-cw__visually-hidden">Pesquisar nas compras desta página</span><input v-model="search" type="search" placeholder="Buscar nesta página por NF, fornecedor, status..." autocomplete="off"></label>
          <span class="sos-cw__count" role="status" aria-live="polite">{{ visibleCount }} de {{ totalCount }} nesta página</span>
        </div>
        <p class="sos-cw__search-note">A pesquisa acima filtra apenas esta página. Para pesquisar todas as compras, use os filtros à esquerda.</p>
        <div v-if="!listed.length" class="sos-cw__empty"><i class="bi bi-inbox" aria-hidden="true"></i><h3>{{ totalCount ? 'Nenhuma compra corresponde à pesquisa local' : empty }}</h3><p>Experimente alterar os filtros ou limpar a pesquisa.</p><button v-if="search" type="button" @click="search = ''">Limpar pesquisa local</button></div>
        <div v-for="group in listed" :key="group.key" class="sos-cw__group">
          <header class="sos-cw__group-head"><div><i class="bi bi-calendar3" aria-hidden="true"></i><h3>{{ group.date }}</h3></div><span>{{ group.rows.length }} {{ group.rows.length === 1 ? 'compra' : 'compras' }}</span></header>
          <div v-if="layout === 'cards'" class="sos-cw__cards">
            <article v-for="row in group.rows" :key="row.key" class="sos-cw__purchase">
              <div class="sos-cw__purchase-top"><div><span class="sos-cw__purchase-id">{{ row.id }}</span><h4>NF {{ row.nf }}</h4><small v-if="row.serie">{{ row.serie }}</small></div><span :class="['sos-cw__status', `sos-cw__status--${statusClass(row.status)}`]">{{ row.status }}</span></div>
              <dl class="sos-cw__details"><div><dt>Fornecedor</dt><dd>{{ row.fornecedor }}</dd></div><div><dt>Valor</dt><dd class="sos-cw__amount">{{ row.valor }}</dd></div></dl>
              <div class="sos-cw__integrations"><span :title="row.estoqueTitle"><i class="bi bi-box-seam" aria-hidden="true"></i> {{ row.estoque }}</span><span :title="row.financeiroTitle"><i class="bi bi-link-45deg" aria-hidden="true"></i> {{ row.financeiro }}</span></div>
              <div class="sos-cw__actions"><a class="sos-cw__primary-action" :href="row.viewUrl"><i class="bi bi-arrow-up-right-square" aria-hidden="true"></i> Abrir compra</a><a v-if="row.editUrl" :href="row.editUrl"><i class="bi bi-pencil" aria-hidden="true"></i> Editar</a><form v-if="row.deleteAction" :action="row.deleteAction" method="POST" @submit="confirmarExclusao($event,row)"><input type="hidden" name="_token" :value="row.deleteToken"><input type="hidden" name="_method" value="DELETE"><button type="submit" class="sos-cw__delete"><i class="bi bi-trash3" aria-hidden="true"></i> Excluir</button></form></div>
            </article>
          </div>
          <div v-else class="sos-cw__table-wrap"><table class="sos-cw__table"><thead><tr><th scope="col">Compra</th><th scope="col">Fornecedor</th><th scope="col">Valor</th><th scope="col">Situação</th><th scope="col">Integrações</th><th scope="col">Ações</th></tr></thead><tbody><tr v-for="row in group.rows" :key="row.key"><td><strong>NF {{ row.nf }}</strong><small>{{ row.id }}</small></td><td>{{ row.fornecedor }}</td><td class="sos-cw__amount">{{ row.valor }}</td><td><span :class="['sos-cw__status', `sos-cw__status--${statusClass(row.status)}`]">{{ row.status }}</span></td><td class="sos-cw__table-integrations"><span :title="row.estoqueTitle">{{ row.estoque }}</span><span :title="row.financeiroTitle">{{ row.financeiro }}</span></td><td><div class="sos-cw__actions"><a :href="row.viewUrl">Visualizar</a><a v-if="row.editUrl" :href="row.editUrl">Editar</a><form v-if="row.deleteAction" :action="row.deleteAction" method="POST" @submit="confirmarExclusao($event,row)"><input type="hidden" name="_token" :value="row.deleteToken"><input type="hidden" name="_method" value="DELETE"><button type="submit" class="sos-cw__delete">Excluir</button></form></div></td></tr></tbody></table></div>
        </div>
        <nav v-if="pagination.length" class="sos-cw__pagination" aria-label="Navegação entre páginas"><template v-for="(p,i) in pagination" :key="i"><a v-if="p.href" :href="p.href" :aria-current="p.current ? 'page' : undefined">{{ p.label }}</a><span v-else :class="{'is-current':p.current}">{{ p.label }}</span></template></nav>
      </section>
    </div>
  </main>
</template>
