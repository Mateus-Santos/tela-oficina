import { createApp } from 'vue';
import PerfilApp from './PerfilApp.vue';
import '../../../css/perfil/vue.css';

function bootPerfilVue() {
    const root = document.querySelector('[data-feux-perfil-vue]');
    if (!root) return;

    const fallback = root.parentElement?.querySelector('form.feux-pf-g29__form');
    if (!fallback) return;
    const csrf = fallback.querySelector('input[name="_token"]')?.value;
    const method = fallback.querySelector('input[name="_method"]')?.value;
    const names = ['nome', 'email', 'cpf', 'rg', 'telefone_1', 'telefone_2', 'data_nascimento'];
    const fields = names.map(name => {
        const el = fallback.elements.namedItem(name);
        const label = fallback.querySelector(`label[for="${name}"]`);
        if (!(el instanceof HTMLInputElement) || !label) return null;
        return {
            name,
            type: el.type,
            value: el.value,
            label: label.textContent.trim().replace(/\s+/g, ' '),
            required: el.required,
            maxLength: el.maxLength,
            placeholder: el.placeholder,
        };
    });
    // Sem token/PUT/campos originais completos: nao ocultar o formulario Laravel.
    if (!csrf || method !== 'PUT' || fields.some(field => !field) ||
        !fallback.action || names.length !== fields.length) return;

    const perfil = fallback.querySelector('input[disabled]')?.value || '';
    const app = createApp(PerfilApp, { action: fallback.action, csrf, fields, perfil });
    try {
        app.mount(root);
        // Os atalhos G29 continuam apontando a secoes visiveis, agora Vue.
        for (const id of ['identidade', 'contato', 'acesso', 'salvar']) {
            const target = fallback.querySelector(`[id="feux-pf-g29-${id}"]`);
            if (target) target.removeAttribute('id');
        }
        fallback.hidden = true;
        fallback.setAttribute('aria-hidden', 'true');
        fallback.style.display = 'none';
        root.hidden = false;
    } catch (error) {
        try { app.unmount(); } catch { /* Fallback nativo segue ativo. */ }
        console.error('FEUX P01B: Vue nao montou; formulario nativo preservado.', error);
    }
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', bootPerfilVue, { once: true });
} else {
    bootPerfilVue();
}
