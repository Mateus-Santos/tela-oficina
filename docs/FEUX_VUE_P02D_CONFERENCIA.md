# P02D — Estação de conferência de compras em Vue 3

- Escopo: somente detalhe de compra em situação `conferindo`, painel Vue sobre o formulário Blade/Laravel existente.
- O painel exibe progresso visual, busca e filtros apenas sobre os itens da compra, com navegação até o input nativo de quantidade recebida.
- Os indicadores de diferenças são informativos; não constituem validação de conferência, estoque, valores financeiros, quantidade aceita ou aprovação.
- Aprovação continua vinculada aos controles oficiais previamente renderizados pelo Laravel; não há botão de aprovação duplicado, nova rota ou API.
- O painel não envia formulários, não escreve dados, não altera campos, não esconde linhas e não modifica tabelas de banco.
- Se o Vue falhar ou o contrato de DOM divergir, a conferência Blade original e o cockpit P02B permanecem funcionais.
- QA real obrigatório: cenário sem itens, zeros recebidos, divergências, avaria, aceite, justificativa, modais de aprovação, permissões, teclado, mobile e tela com dados reais.
- Reconciliacao com development e homologação antes de PR. Sem deploy, sem push e sem alteração de master.
