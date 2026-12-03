import { inicializarFeedbackFormulario } from './components/form-feedback.js';
import { inicializarRascunhoCompra } from './compras/rascunho-sessao.js';
import inicializarChaveNfe from './compras/chave-nfe.js';
import inicializarItensCompra from './compras/itens.js';
import inicializarAnexosCompra from './compras/anexos.js';
import inicializarFluxoG14 from './compras/fluxo-ux-g14.js';
import inicializarWorkspaceFormularioCompra from './compras/vue/form-main.js';

document.addEventListener('DOMContentLoaded', function () {
    inicializarChaveNfe();
    inicializarItensCompra();
    inicializarAnexosCompra();
    inicializarFeedbackFormulario();
    inicializarRascunhoCompra();
    inicializarFluxoG14();
    inicializarWorkspaceFormularioCompra();
});
