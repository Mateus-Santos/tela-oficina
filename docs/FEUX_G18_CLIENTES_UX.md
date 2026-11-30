# FEUX G18 - Clientes: listagem, cadastro, edicao e ficha

## Escopo
- Listagem responsiva mantida, agora com indicador de resultados e estilo unificado.
- Cadastro e edicao com acoes superiores e links internos; submit continua nativo.
- Ficha com atalhos para resumo, veiculos vinculados e dados pessoais.
- Correcoes de foco dos erros sem criar regras de validacao frontend concorrentes.

## Contratos preservados
- Pessoa existente vs. nova pessoa, criacao opcional de usuario, CPF, telefone, pontos e confirmacao.
- `@csrf`, `@method('PUT')`, campos e rotas do Laravel; `cadUser.js` continua ativo.
- Listagem com filtros nome/CPF/telefone, tabela desktop, cards mobile e exclusao oficial.
- A ficha preserva o relacionamento `veiculosClientes`, demais sections e autorizacoes legadas.
- Nenhum controller, Action, Request, migration, policy, banco, Docker, deploy ou master alterados.

## Criterios de QA autenticado antes de homologar
- Criar cliente com pessoa nova e com pessoa existente, verificar validacoes e erro de CPF duplicado.
- Confirmar criacao de usuario somente quando explicitamente selecionada e autorizada.
- Editar cliente e voltar para a ficha, verificar dados e vinculos preexistentes.
- Buscar por nome/CPF/telefone, paginar, conferir mobile, foco e teclados.
- Excluir apenas em ambiente de testes, conferir as restricoes de vinculos do backend.

## Integracao
G18 e commit local isolado a partir de G17. Reconciliacao de historico G12-G18 com development
é obrigatoria antes de publicar PR. Sem push, merge, rebase ou deploy automaticos.
