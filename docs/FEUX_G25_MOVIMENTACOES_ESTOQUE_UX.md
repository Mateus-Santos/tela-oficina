# FEUX G25 — Modernização de Movimentações de Estoque

## Escopo
Somente frontend da listagem administrativa `resources/views/estoque/movimentacoes.blade.php`.
- Navegação por atalhos para filtros, histórico e estoque, sem alterar parâmetros GET.
- Histórico continua na mesma tabela e na mesma iteração Blade. Apenas CSS faz adaptação para cartões em telas pequenas; todos os oito campos permanecem visíveis.
- Indicador de quantidade total paginada, sem totalizar saldos ou inventar cálculos.
- Mantém filtros por produto e ID exato, tipo, data inicial/final e paginação original.

## Contratos e segurança
- Preserva origem documental (Compra, Devolução da Compra, Nota), ligações pelo ID documental real, usuário e observações.
- Mantém dados originais de quantidade, tipo (entrada/saída/ajuste), saldo anterior/posterior e valor unitário.
- Não cria ações de lançamento, edição ou exclusão. Não altera controller, requests, models, rotas, migrations, actions, serviços, JS ou backend.
- Execução sem escrita no banco, no Docker ou na produção. Commit exclusivamente local na FEUX.

## Homologação
Regressão Node e build Vite no clone isolado antes do commit. QA real ainda necessário: desktop/mobile, filtros, paginação, origem manual, Compra, Nota, Devolução, ajustes positivos/negativos/zero, saldos históricos, produtos removidos, imagens ausentes e permissões.
Reconciliar o histórico FEUX G12–G25 com development em fluxo separado, com revisão de conflitos e sem deploy automático.
