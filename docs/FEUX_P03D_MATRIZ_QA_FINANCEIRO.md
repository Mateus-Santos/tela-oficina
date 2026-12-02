# FEUX P03D — Matriz de homologação visual e funcional

**Base:** feature `feature/modernizacao-frontend` com P04 `e6cc989f7447f3079b523a4c460405a3f21ca1ec`. **Escopo:** oito telas de Contas a Receber e Contas a Pagar. **Estado:** pendente de execução humana no navegador.

| ID | Tela / jornada | Verificação | Evidência esperada |
|---|---|---|---|
| 01 | Receber — listagem | Indicadores de valor, total vencido e contas em aberto | Mesmos valores do Laravel pré-P03D |
| 02 | Receber — filtros | Cliente, status, nota, período, limpar e paginação | Mesmos GET e resultados do backend |
| 03 | Receber — agenda | Grupos por data, saldo, vencimentos e ações condicionais | Nenhum pagamento criado ao navegar |
| 04 | Receber — cadastrar | Cliente/nota, valores, parcelas e anexos | Um único formulário, CSRF e validações intactos |
| 05 | Receber — editar | Pré-preenchimento, permissão de editar e tratamento de erros | PUT original, sem apagar parcelas |
| 06 | Receber — ficha | Resumo, anexos, parcelas e recebimentos | Ações autorizadas e históricos preservados |
| 07 | Receber — estorno | Apenas em ambiente de homologação com dados sintéticos | Confirmações e permissão Laravel preservadas |
| 08 | Pagar — listagem | Total, pago, em aberto e vencido | Valores idênticos ao backend |
| 09 | Pagar — filtros | Fornecedor, descrição, status, datas, limpar e paginação | GET original e filtro correto |
| 10 | Pagar — agenda | Grupos por vencimento, pagos/saldos e ações | Mesmas condições e links |
| 11 | Pagar — cadastrar | Compra vinculada, fornecedor, descrição, valor e parcelas | Formulário Laravel único e íntegro |
| 12 | Pagar — editar | Bloqueios após pagamentos, vínculos de compra e saldo | Controles do servidor mantidos |
| 13 | Pagar — ficha | Seções Dados, Parcelas, Anexos e Pagamentos | Sem perda de campos ou modais |
| 14 | Pagar — cancelar e estornar | Apenas sandbox, usuários autorizados e não autorizados | Modal e regras Laravel inalterados |
| 15 | Responsividade | 320, 375, 390, 768 e 1440 px | KPIs legíveis, filtros e ações utilizáveis |
| 16 | Acessibilidade | Teclado, foco, leitor de tela, zoom 200%, redução de movimento | Navegação e formulários sem bloqueios |
| 17 | Falha JS | JavaScript desabilitado | Blade e operações essenciais permanecem acessíveis |
| 18 | Negativos | Sessão expirada, sem permissão, erro de validação e upload inválido | Erros exibidos, sem operação não autorizada |

**Critério de aprovação:** evidências do navegador, comparação com a versão anterior dos mesmos dados, nenhuma divergência financeira ou de permissão, e CI/regressão PHP/MySQL isolada antes do PR. Não testar estornos ou pagamentos em dados de produção.
