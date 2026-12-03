// S01/S02: progressivamente substitui os forms Blade. Envio permanece POST+_method PATCH no Laravel.
import { createApp } from 'vue';
import SociosRenegociacao from './vue/SociosRenegociacao.vue';
import '../../css/financeiro/socios-s01s02.css';

function iniciar() {
    document.querySelectorAll('[data-socios-s12-root]').forEach(root => {
        const fallback = root.querySelector('[data-socios-s12-fallback]');
        try {
            const config = JSON.parse(root.getAttribute('data-socios-s12-config') || '{}');
            const mount = document.createElement('div');
            root.prepend(mount);
            createApp(SociosRenegociacao, { config }).mount(mount);
            if (fallback) fallback.hidden = true;
        } catch (erro) {
            // Não remover controles nativos se o contrato mudar ou o Vue não montar.
            console.error('[Sócios S01/S02] Falha ao iniciar interface; formulários Laravel mantidos.', erro);
        }
    });
}
if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', iniciar, { once: true });
else iniciar();
