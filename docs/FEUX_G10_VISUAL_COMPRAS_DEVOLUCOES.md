# FEUX G10 — Modernizacao visual de Compras e Devolucoes

## Escopo

Somente classes de escopo nas quatro telas Blade de Compras/Devolucoes,
um parcial SCSS carregado por `_app.scss`, teste JS e este documento.

- Listagem de Compras: cards, filtros, agrupamentos e cards mobile.
- Detalhes de Compra: navegacao por ancoras, cards, tabelas e alertas.
- Devolucao operacional: campos, selecao visual de itens e previa.
- Devolucao documental: hierarquia do formulario, escolhas e mensagens.
- Foco de teclado, contraste em superficies claras, responsividade e
  respeito a preferencia de movimento reduzido.

## Contratos preservados

Nenhuma alteracao de rota, name/id dos campos, acao POST, CSRF, UUID,
regra de estoque, abatimento financeiro, controller ou migracao.
As duas modalidades de devolucao continuam distintas e intocadas.
A identidade amarela sobre o cabecalho escuro da marca fica preservada.

## QA visual obrigatorio antes do merge

Homologar em base de teste com login admin, em larguras 360px, 768px,
1024px e 1440px: filtros, cards, tabelas, status, form e confirmacoes.
Examinar contraste, tabulacao por teclado, nomes acessiveis,
altura do menu, scroll horizontal, modais e erros dos inputs.
Criar e registrar devolucao apenas em base de homologacao, nunca producao.

## Integracao

Somente branch `feature/modernizacao-frontend`; PR em rascunho contra
`development`; nunca tocar `master`, Docker, MySQL ou worktree Laravel.
O script G10 bloqueia a publicacao ate o PR #163 ter sido integrado
para impedir que G10 amplie o escopo de um PR FEUX existente.
