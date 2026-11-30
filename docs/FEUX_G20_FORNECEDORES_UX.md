# FEUX G20 — Modernização de Fornecedores

## Escopo
Somente frontend: listagem administrativa, cadastro, edição e ficha do fornecedor.
- Tabela desktop preservada e cards mobile com nome, CNPJ, telefone, e-mail, produtos e compras.
- Resumo paginado e ações oficiais: abrir ficha, editar e excluir quando permitido.
- A exclusão no mobile respeita `compras_count == 0`, como a tabela original; o controlador continua validando a existência de compras no servidor.
- Ações superiores e atalhos para campos no cadastro/edição, sem formulários novos.
- Ficha com navegação para dados e vínculos, sem novas consultas ao banco.
- Ajustes `autocomplete` e `inputmode` no partial existente, mantendo nomes e limites dos campos.
- SCSS exclusivo `.cadastro.feux-forn-g20`, sem afetar páginas públicas.

## Contratos preservados
- `fornecedores.index`, `.create`, `.store`, `.show`, `.edit`, `.update`, `.destroy`.
- `@csrf`, `@method('PUT')`, exclusão `POST`/`DELETE` e confirmação.
- `withCount(['produtos', 'compras'])`, paginação e filtros por nome/CNPJ.
- Actions, requests, permissões e bloqueio de exclusão de fornecedores com compras vinculadas continuam no Laravel.
- Nenhuma alteração em controller, model, policy, action, request, rota, migração, banco, Docker, VPS ou master.

## Integração e QA
Testes de regressão Node e build Vite são executados em clone local isolado antes do commit.
QA real pendente: desktop/mobile, filtros, cadastro, edição, ficha, campos opcionais e exclusão permitida/bloqueada.
A reconciliação FEUX com `development` exige procedimento separado e autorização antes de PR/deploy.
