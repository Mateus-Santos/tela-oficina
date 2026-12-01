import { createApp } from 'vue';
import MontadorasIndex from './MontadorasIndex.vue';
import MontadoraForm from './MontadoraForm.vue';
import '../../../css/montadoras/vue.css';

// Uma ilha Vue por tela: rotas, validacao, paginacao e autorizacao continuam no Laravel.
// O Blade antigo so e ocultado depois da montagem ter terminado com sucesso.
const root = document.getElementById('sos-montadoras-vue');
if (root) {
  try {
    const data = root.dataset;
    const fallback = document.getElementById('sos-montadoras-fallback');
    const pagination = document.getElementById('sos-montadoras-pagination');
    const page = data.page;
    let component;
    let props;
    if (page === 'index') {
      const node = document.getElementById('sos-montadoras-seed');
      const items = JSON.parse(node?.textContent || '[]');
      if (!Array.isArray(items)) throw new Error('Lista de montadoras invalida');
      component = MontadorasIndex;
      props = {
        items, indexUrl: data.indexUrl, createUrl: data.createUrl,
        veiculosUrl: data.veiculosUrl, nome: data.nome || '',
        total: Number(data.total || 0), filtered: data.filtered === '1',
        success: data.success || '', error: data.error || '', csrf: data.csrf,
      };
    } else if (page === 'create' || page === 'edit') {
      const errors = JSON.parse(document.getElementById('sos-montadoras-errors')?.textContent || '[]');
      if (!Array.isArray(errors)) throw new Error('Erros de validacao invalidos');
      component = MontadoraForm;
      props = {
        mode: page, action: data.action, indexUrl: data.indexUrl,
        initialName: data.nome || '', csrf: data.csrf, errors,
      };
    } else {
      throw new Error('Tela Vue de montadoras desconhecida');
    }
    if (!props.csrf || !component) throw new Error('Contrato Vue incompleto');
    createApp(component, props).mount(root);
    // Componente montado: nao duplicar formularios operacionais no DOM ativo.
    if (fallback) fallback.hidden = true;
    if (pagination) pagination.hidden = false;
    root.dataset.ready = '1';
  } catch (error) {
    // Falha segura: a versao Blade permanece funcional, sem mudar endpoints.
    root.replaceChildren();
    console.error('Falha ao iniciar Montadoras Vue; mantendo Blade.', error);
  }
}
