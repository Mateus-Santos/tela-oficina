# FEUX G23 — Modernização de Contas a Pagar

## Escopo
Somente frontend das quatro telas administrativas de Contas a Pagar.
- Listagem: navegação Resumo/Filtros/Agenda, mesma tabela por grupo de vencimento adaptada ao celular; nenhuma consulta ou operação financeira duplicada.
- Cadastro e edição: atalhos para os campos existentes de descrição, fornecedor, compras vinculadas, vencimento e observações; partial oficial intacto.
- Ficha: atalhos para dados, parcelas, anexos e pagamentos; partials e modal de cancelamento preservados.
- SCSS restrito a `data-feux-cp-g23`, sem alterar as telas públicas.

## Contratos financeiros
- Métodos, CSRF, rotas, parâmetros, inputs, seletores, máscaras, script `conta-pagar.js` e permissões preservados.
- Não modifica cálculos, valores já pagos, vínculos de compras, parcelas, pagamentos, estornos, anexos, cancelamento e regras de validação.
- Nenhum controller, action, model, request, migration, rota ou serviço alterado.
- Execução sem escrita no banco, Docker, servidor ou produção; commit exclusivamente local.

## Validação e homologação
Testes Node e build Vite são executados em clone local. QA real obrigatório em desktop e mobile: filtros, agenda de parcelas vencidas e parcialmente pagas, vínculo de compras, cadastro, edição após pagamento parcial, parcelas, anexos, pagamentos, estornos e cancelamentos. Rodar testes Laravel/MySQL em ambiente isolado antes de integração e deploy.
Reconciliação FEUX G12–G23 com development é etapa separada e exige análise de conflitos, revisão e PR.
