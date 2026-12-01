# FEUX P02C — Cadastro e edição de Compras: workspace Vue 3

## Escopo

- Cabeçalho redesenhado em Vue 3, progresso dos campos essenciais, indicadores e navegação por quatro áreas (três na edição).
- Resumo **reativo e somente leitura** do formulário existente: fornecedor, NF, quantidade de produtos, arquivos selecionados e valor visual já calculado pelo JS nativo.
- Ações Vue de navegação, adicionar produto e salvar delegam aos controles nativos. Não cria novo request, endpoint, cálculo contábil ou autorização.
- CSS escopado à classe `sos-cf-active`, aplicada somente após montagem Vue bem sucedida.
- Preserva integralmente `resources/views/compra/create.blade.php`, `edit.blade.php`, `_form.blade.php`, os formulários, o CSRF, `PUT`, os nomes de campos, upload, validadores Laravel, autosave de rascunho, máscaras, itens e pesquisa de produtos.
- **Fallback Blade automático** quando não há JavaScript, quando as âncoras do contrato falham ou quando a montagem lança erro.

## Limitações

Este patch moderniza o **desenho e a navegação do cadastro e edição**; os inputs e o fluxo de submissão são ainda Blade/Laravel. O percentual apresentado é uma orientação de preenchimento, nunca uma validação de negócio. O valor total é lido da prévia nativa e não recalculado pelo Vue.

## Homologação (QA real no navegador, antes de PR)

1. Criar uma compra com dois produtos; selecionar fornecedor e NF; conferir o progresso e o total sem duplicar requests.
2. Adicionar/remover produtos, pesquisar itens, testar chave fiscal de 44 dígitos, descontos, frete, anexos e erros de validação.
3. Editar compra pendente e conferir preservação de `PUT` e dos dados já salvos.
4. Verificar sem JS (fallback), erros Laravel, navegação por teclado, 360/768/1280 px, contrastes, scroll, permissões e sessão.
5. Conferir que `development`, `master`, controllers, banco de dados e produção não sofreram escrita.

`reconciliacao` entre FEUX e development e CI ainda pendentes; **sem deploy**.
