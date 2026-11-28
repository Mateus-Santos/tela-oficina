# FEUX G08 — Paridade operacional de Notas, sem reimplementar backend

## O que este PR entrega

- Gerenciamento de desconto geral por categoria no modal Vue (R$ / percentual),
  com distribuição em centavos pelos descontos dos itens, sem alterar o payload
  oficial nem duplicar calculadoras financeiras do backend.
- Detalhes da Nota: garantia por item, subtotal/descontos e observações quando
  fornecidas pela API existente.
- Duplicação da Nota via rota oficial `GET /notas/{nota}/duplicar`; processo de
  duplicação permanece protegido e processado pelo Laravel.
- Regressão automatizada dos cálculos de apresentação, das rotas e do escopo CSS.

## Contratos preservados

- Criação/edição: `StoreNotaRequest`, `UpdateNotaRequest`, `CriarNota`,
  `AtualizarNota`; proteção contra duplicatas/estoque segue no backend.
- Finalização: `FinalizarNota` e suas verificações oficiais.
- Cancelamento e exclusão: ações protegidas; nunca apenas alteração visual.
- Upload de anexos via formulário oficial; arquivos privados.
- Financeiro: Conta a Receber oficial; consulta de parcelas no Vue é somente leitura.
- PDFs: PDF cliente, download e PDF interno com senha seguem as rotas oficiais.

## Pendências REAIS para aposentar as telas legadas (não declarar paridade total)

1. Gestão de anexos dentro do Vue: listar e consultar com permissões, editar tipo/
   observações, substituir e excluir. Hoje a API Vue não expõe anexos nem URLs
   e controles de mutação; o Blade legado é usado para gestão. Exige contrato
   Laravel de listagem e operações seguras ou incorporação de componente oficial.
2. Operações financeiras especializadas e baixa/alteração de parcelas são da
   Conta a Receber e não devem ser duplicadas no componente de Notas.
3. Duplicação hoje é o fluxo oficial Laravel, acessível pelo Vue. Se exigido
   sem sair do Vue, o agente Laravel precisa expor prévia/execução segura.
4. Cadastro rápido de cliente, veículo e produto ainda abre as rotas oficiais
   em outra aba. Para operação 100% no modal são necessários componentes e
   contratos homologados, sem perda de rascunho.
5. Homologação real autenticada da Central: criar/editar Nota com produtos e O.S.,
   estoque insuficiente, garantia, desconto R$/%, finalização e parcelamento,
   cancelamento, upload, downloads, status HTTP 401/403/419/422/500,
   acessibilidade e mobile. Executar apenas em base de homologação.
6. Paridade de áreas correlatas: portal do cliente, cobrança e O.S. devem ser
   validados com o agente Laravel; não remover Blade antes dos testes finais.

## Critério de encerramento

Não remover `/notasitem/create`, o Show legado nem o fallback de anexos até
homologar as pendências e as regras de segurança em integração. Este patch
amplia a paridade funcional, mas não declara migração total concluída.

## Integração

Somente `feature/modernizacao-frontend` -> PR em rascunho para `development`.
Não realizar merge/deploy, alteração de migrations, MySQL, master ou do
worktree de outro agente por este Gate.
