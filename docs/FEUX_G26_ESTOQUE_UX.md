# FEUX G26 — Modernização de Estoque

## Escopo
Somente frontend da listagem administrativa de estoque, do formulário de saída e do formulário de ajuste.
- Listagem: cartões responsivos pela mesma tabela HTML, sem duplicar consultas ou ações, com resumo, filtros e links por produto.
- Saída: resumo do produto e campos originais de quantidade/observações. Mantém a validação do servidor.
- Ajuste: resumo do produto e campos originais de novo saldo/motivo; preserva integralmente o preview JavaScript e a vinculação opcional com Nota.
- G25 Movimentações de Estoque permanece intacto funcionalmente; o teste G25 de rotas é corrigido para verificar a base imutável G24 e não exigir novamente uma rota já adicionada no G25.

## Contratos e segurança
- O saldo físico da oficina é distinto de estoque observado por fornecedor. A tela de estoque não cria entradas: compras e operações existentes permanecem responsáveis pelos respectivos lançamentos.
- Mantém filtros, paginação, links, saldos, estoque mínimo, status e ações existentes.
- Nenhum controller, request, action, rota, migration, banco ou serviço alterado. Sem escrita no banco ou no Docker; nenhum deploy, push ou alteração na produção.
- Estilos restritos a `[data-feux-est-g26]`, sem CSS global ou alteração do portal cliente.

## QA real pendente
Verificar desktop e mobile, todos os filtros, estoque baixo/zerado, produtos sem imagem, saída com quantidade inválida/válida, ajuste positivo/negativo/sem mudança e retorno à Nota, operações e permissões. Exigir QA real e testes Laravel/MySQL em ambiente controlado antes da integração.
Reconciliar G12–G26 com a development em etapa separada e auditada antes de PR.
