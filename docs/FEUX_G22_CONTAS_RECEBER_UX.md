# FEUX G22 — Modernização de Contas a Receber

## Escopo
Somente frontend das quatro telas administrativas de Contas a Receber.
- Listagem: navegação Resumo/Filtros/Agenda e reflow responsivo de **uma única tabela** em cada grupo por vencimento; não duplica botões, links ou formulários financeiros.
- Cadastro: navegação entre Cliente/Nota, Dados/Valores, Parcelamento e ação nativa final.
- Edição: links para os campos existentes; botão Salvar original mantido.
- Ficha: acesso por âncoras aos resumos, dados, anexos, parcelas e recebimentos.
- CSS isolado em `data-feux-cr-g22` e import SCSS único, sem interferência pública.

## Contratos e segurança
- Somente frontend: nenhum controller, request, action, model, rota, migration ou serviço alterado.
- Métodos, CSRF, `old()`, campos, IDs, seletores JS, upload de anexos e vínculo de Nota preservados.
- Nenhuma mudança de cálculo de parcela, juros, multa, desconto, saldo, status, estorno ou recebimento.
- Não cria botão extra de registrar, estornar, excluir ou salvar; a listagem adapta a mesma tabela para mobile.
- Execução sem escrita no banco, no Docker, no servidor ou em produção. FEUX permanece em commit local.

## Validação e homologação
Regressão Node e build Vite em clone local isolado. QA real ainda obrigatório em desktop/mobile: filtros, listagem com parcelas vencidas, parciais e quitadas, cadastro vinculado à Nota, categoria, parcelamento, alteração de contas sem recebimentos, documentos e histórico. Testar Laravel/MySQL em ambiente isolado antes de integrar ou fazer deploy.
Reconciliar G12–G22 com a development em fluxo separado e com revisão de conflitos antes de PR.
