# FEUX P03G — Matriz de QA Financeiro dos Sócios

**Status inicial: PENDENTE.** Usar dados sintéticos em ambiente autorizado e isolado. Não gerar pagamentos, retiradas ou estornos reais para testar layout.

| ID | Tela/caso | Critério |
|---|---|---|
| S01 | Índice dos sócios | Nomes, saldo, dívidas e retiradas idênticos ao backend; cadastrar sócio com erro/sucesso |
| S02 | Ficha do sócio | Acesso a pagar e receber; saldo/retiradas preservados; navegação por seções |
| S03 | Nova conta a pagar | Categoria, credor, datas, valores, quantidade; personalizar parcelas e validar soma |
| S04 | Editar parcelas | Bloqueio de contas encerradas; parcela paga mínima; justificativa obrigatória e histórico intacto |
| S05 | Pagamentos pessoais/oficina | Origem mantida; lançamento na parcela correta; retirada automática só pelo backend |
| S06 | Retiradas/remuneração | Impedir duplicidade operacional; estorno com justificativa e bloqueio de estorno de retirada originada de pagamento |
| S07 | Contas a receber | Cadastrar com dinheiro/pix/cartão e forma de identificação; saldo e origem preservados |
| S08 | Recebimentos | Forma de pagamento obrigatória quando aplicável; parcelas, máximos, datas e estorno |
| S09 | Anexos | Upload com limites, lista privada, visualizar, baixar, editar e excluir; conta encerrada read-only |
| S10 | Erros de validação | Laravel `old()`, mensagens do servidor, CSRF, sessão expirada e perfil sem permissão |
| S11 | Mobile 320/375/390/768 px | Todas as tabelas em cartões, sem rolagem horizontal obrigatória, com campos e botões acessíveis |
| S12 | Desktop 1280/1440 px | Tabelas completas, informação financeira e ações bem hierarquizadas |
| S13 | Teclado/contraste | Tab/Shift+Tab, foco visível, zoom 200%, labels, diálogos e Bootstrap modais |
| S14 | Sem JavaScript | Todos os formulários nativos e navegação continuam visíveis; a personalização dinâmica depende do JS existente |
| S15 | Integração backend paralelo | Comparar novas regras, campos, estados de conta e lógica de valor total antes de liberar release |
| S16 | Regressão PHP/MySQL | Executar testes FinanceiroSocios* em banco isolado com o commit do backend final |
| S17 | Compras P04 e Notas | Confirmar ausência de alterações no módulo e links externos não quebrados |

**Critério de release:** QA real aprovado, reconciliação com backend final e CI oficial. Não fazer merge para `development`, `master` ou deploy automaticamente.
