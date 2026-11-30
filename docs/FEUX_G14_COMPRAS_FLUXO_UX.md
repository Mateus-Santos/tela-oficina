# FEUX G14 — Compras / fluxo UX sem mutacoes de dominio

## Escopo

- Formularios de Compra (create/edit): toolbar persistente com Salvar/Atualizar,
  cancelamento, acesso a Dados, Produtos, Valores e Anexos (quando disponiveis).
- Resumo somente visual da contagem de cards e texto do total ja calculado pela UI.
  Nenhum calculo, arredondamento, alteracao de request, regra fiscal ou financeira.
- Show: acoes principais no topo, atalhos para partes extensas do documento,
  conferencia acessivel no inicio e ao final da tabela, aprovacao via modal existente.
- Modal de aprovacao: rolagem interna e rodape legivel no celular; nenhuma nova acao.
- Estados de foco, ergonomia mobile e escopo fechado apenas a Compras.

## Integridade

- Rotas, CSRF, method PUT, operacoes de estoque/financeiro, APIs, migrations e
  autorizacoes Laravel preservadas. G10/G13 de devolucoes tambem preservados.
- Sem push, PR, merge, deploy, Docker, banco ou arquivos do worktree development.
- Precondicoes restritas ao G13 local e ao PR164 integrado, com
  development no merge G11 esperado. Sem rebase nesta etapa.

## QA para navegador antes de integracao

- Criar Compra, editar Compra pendente, cadastrar mais de 10 itens e rolar.
- Recalculo existente de subtotal/descontos/total, inserir/remover produto.
- Verificar toolbar no topo, sumario e navegacao na tela menor.
- Conferir Compra com divergencia/quantidade zero (sem criar financeiro).
- Aprovar com e sem conta, parcelas, estados bloqueados, sem alteracao de submissao.
- Listagem, devolucao operacional/documental, upload de anexos, teclado e mobile.
- Reconciliar commits G12-G14 em etapa propria, antes de qualquer publicacao;
  nao executar rebase ou reset dentro do G14. PR164 ja integrado.
