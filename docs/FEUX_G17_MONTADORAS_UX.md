# FEUX G17 — Montadora

- Base local: G16 `f32284264d83a36809ac78b7bfcfa16a62ed8b3c`.
- Escopo: listagem, cadastro e edição de montadoras.
- A listagem mantém consulta filtrada por nome, paginação, ações oficiais de edição
  e exclusão com confirmação; apresenta cartões mobile e tabela desktop.
- O formulário compartilhado mantém o campo `nome`, `old()`, limite 255,
  validação da Request e a unicidade da montadora. Nenhum endpoint novo.
- Foi removido Markdown literal acidental (três crases) nas três views.
- O backend continua impedindo exclusão de montadoras com veículos vinculados.
- Sem alterações em Controller, FormRequest, Action, banco, migration, Docker,
  master, development ou infraestrutura.
- Gate: snapshot -> testes Node -> build Vite -> segunda guarda -> 8 arquivos -> commit local.
- QA autenticado em desktop/celular continua obrigatório antes de deploy.

## Próxima frente

Clientes (5º módulo da ordem oficial), depois Veículos dos Clientes.
Antes de publicar, reconciliar os commits FEUX locais com development e garantir CI.
