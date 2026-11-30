# FEUX — Ordem oficial de modernizacao e encerramento do legado

A ordem abaixo foi definida pelo proprietario do projeto em 28/11/2026.
O FEUX cuida de interface, UX, acessibilidade, responsividade e componentes.
Seguranca, APIs, contratos autoritativos, estoque e financeiro sao do agente Laravel.
Um ajuste de API estritamente informativo pode ser proposto pelo FEUX, com handoff
obrigatorio ao Laravel, como neste G11.

## Ordem de trabalho

1. NOTAS — nucleo operacional, incluidos O.S., Show, formularios e anexos
2. COMPRAS
3. VEICULOS
4. MONTADORA
5. CLIENTES
6. VEICULO CLIENTES
7. FORNECEDOR
8. FORMAS DE PAGAMENTO
9. CONTAS A RECEBER
10. CONTAS A PAGAR
11. PRODUTOS
12. MOVIMENTACOES DE ESTOQUE
13. ESTOQUE
14. USUARIOS
15. LISTAGEM NOTAS CLIENTES (SEM KANBAN)
16. PERFIL DO USUARIO
17. ETAPAS ATENDIMENTOS
18. FORMAS DE PAGAMENTOS (repetida na prioridade original; consolidar quando chegar ao modulo)
19. CATEGORIAS FINANCEIRAS
20. COLABORADORES
21. MARCAS
22. TODO O RESTO — inventario e posterior modernizacao

## G11: comparacao com Show legado

O Show legado exibe descricao, tipo, quantidade, precos e descontos, marca,
codigo interno, codigo fabricante, barras, imagem e estoque minimo/atual.
O detalhe JSON Vue nao disponibilizava todos os metadados informativos.
O G11 adiciona esses campos como extensao aditiva SOMENTE DE LEITURA no
`NotasVueController::detalhe`, utilizando os mesmos relacionamentos de `NotaController::show`.
Revisao Laravel obrigatoria desse arquivo antes de merge.

Frontend: componente `NotaItemDetalhe.vue` reutilizavel com fallback de imagem,
barra de acoes no TOPO, menu de acoes secundarias, confirmacao de finalizacao
perto do topo e uma area principal de rolagem. Nao mover regra de negocio.

## Criterio de encerramento do legado

Nao excluir Show legado, formulario legado, anexos ou rotas ate haver
paridade autenticada de operacoes e permissoes, QA mobile/desktop,
CI e homologacao operacional. Toda remocao de legado depende do Laravel.

## Integracao

Branch exclusiva `feature/modernizacao-frontend`, PR draft para `development`.
Nao executar merges, deploys, migrations ou alteracoes em MySQL/Docker.
Preservar worktree Laravel `~/projetos/sosmecanica` e `master`.
G10 de Compras/Devolucoes permanece reservado para DEPOIS da consolidacao de Notas.
