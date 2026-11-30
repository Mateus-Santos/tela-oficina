# FEUX VUE-P01A — Migracao funcional de Montadoras

## Base e arquitetura
Base local P00A `2f7187587d2d118e5a23fb6084860ee8c86ced4c`. Migracao real para Vue 3: MontadorasIndex.vue e MontadoraForm.vue renderizam listagem, filtro, cadastro e edicao. Blade continua como layout, injecao de estado autorizado pelo Laravel e fallback operacional ate QA real; o componente principal e montado via Vite. Nao e uma SPA e nao usa APIs novas.

## Contratos e seguranca
- A lista e consultada, filtrada por nome e paginada no servidor como antes. Apenas os 15 registros autorizados da pagina sao serializados com @json e os destinos das rotas oficiais.
- Pesquisa usa GET original. Cadastro e edicao usam POST nativo com CSRF e metodo PUT; as mesmas FormRequests recebem o campo nome. Exclusao usa POST + _method=DELETE + confirmacao, preservando bloqueio de montadoras com veiculos associados.
- Montagem Vue bem sucedida oculta o fallback Blade. Em falha, Blade permanece acessivel. Sem alteracao em controller, FormRequest, middleware, database, rotas ou permissoes.

## Design
Tipografia compartilhada com P00A, labels 16px, texto escuro sobre superficie clara, botoes 44px, foco visivel, tabela desktop e cards mobile. CSS somente no namespace sos-montadoras-vue, sem afetar outros modulos.

## Homologacao pendente
QA real no navegador antes de integrar: criar, editar, pesquisar, limpar, paginar, confirmar/cancelar exclusao, exclusao proibida com veiculos, erros de validacao e login sem permissao, mobile 375px e desktop 1440px, contraste computado e testes PHP em ambiente isolado. Confirmar que se JavaScript falhar, fallback opera. O legado Blade e SCSS G17 permanecem ate homologacao, depois avaliar exclusao segura sem afetar tests/rotas.

O script de instalacao nao faz push, PR, merge, deploy, Docker, reset, rebase; sem escrita no banco durante a instalacao. As operacoes normais de cadastrar, editar e excluir continuam gravando no banco apenas apos uma acao autorizada do usuario pelo Laravel. Reconciliacao com development ainda pendente.
