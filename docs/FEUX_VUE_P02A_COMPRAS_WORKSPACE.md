# FEUX VUE-P02A — Central de Compras (listagem)

Base local: `e9f5d1504dd7847749cf9b650b0bdd6d9da8fa8d`.

## O que mudou
- **Vue 3 real** renderiza a listagem em workspace com indicadores, barra de estados, sidebar de filtros, cartões/lista, busca local e navegação.
- Diferente dos patches G12–G29, não é apenas um estilo adicional ao Blade: o DOM ativo é renderizado pelo componente `ComprasWorkspace.vue`.
- O Laravel continua processando filtros GET por NF, fornecedor, status e datas. A busca digitada diretamente no workspace é **somente da pagina atual**.
- O componente lê o HTML de compras já renderizado e autorizado no Blade, inclusive textos de indicadores de estoque/financeiro, URLs de ações e formulários de exclusão. Nenhuma API nova, nenhum controller alterado.
- As operações de consulta/edição/exclusão preservam as URLs do backend; exclusão usa token CSRF, POST + `_method=DELETE`, confirmação nativa e só aparece quando o Blade original a autorizou.
- Blade original como fallback integral. Somente é ocultado após `app.mount` com êxito. Se estrutura renderizada mudar ou Vue falhar, Blade permanece.

## O que nao mudou
Não migra ainda show/cadastro/conferência/aprovação/devoluções para Vue. Sem deploy, sem banco, sem backend, sem alteração de regras fiscais/estoque/financeiro. Nao habilita Central de Notas automaticamente.

## QA real, reconciliacao e producao
Antes de PR/release: QA real no navegador em 320/375/768/1440 px, zoom 200%, foco/teclado e contraste; comprovar situação, datas, paginação, busca, filtro, integração e DELETE (inclusive negativo); testar falha JavaScript para fallback; executar testes Laravel em ambiente isolado, reconciliacao com `development` e verificacao CI. Nenhuma homologacao visual ou funcional de producao esta implícita nos testes Node/Vite.
