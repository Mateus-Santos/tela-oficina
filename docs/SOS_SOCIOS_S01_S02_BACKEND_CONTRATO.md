# Contrato definitivo do backend S01/S02 — Sócios

Backend isolado do frontend P03G. O agente frontend é responsável por formular as telas.

## Rotas administrativas (PATCH)

| Operação | Nome da rota |
|---|---|
| Reajustar dívida a pagar | `socios-financeiro.contas.valor.update` |
| Reajustar dívida a receber | `socios-financeiro.receber.valor.update` |
| Reprogramar parcelas a pagar | `socios-financeiro.contas.reprogramar` |
| Reprogramar parcelas a receber | `socios-financeiro.receber.reprogramar` |

Todas recebem sessão Laravel, CSRF e retornam redirect com sucesso/erros de validação.

**S01 — Reajuste**: campos `novo_valor_total` (decimal com ponto) e `motivo` (texto 10–500 caracteres). Não reduzir abaixo de pagamentos/recebimentos ativos, nem baixar parcela abaixo do que foi liquidado. Histórico em `contas_socios_renegociacoes`.

**S02 — Reprogramação**: `motivo` (5–500 caracteres); `parcelas[]` com `id`, `valor`, `data_vencimento` (AAAA-MM-DD) e `remover` (0/1 opcional); `novas_parcelas[]` com `valor` e `data_vencimento`. O total ativo deve continuar igual ao total da conta. Uma parcela com qualquer histórico financeiro, inclusive estornado, não pode ser arquivada. O backend mantém auditabilidade em `parcelas_socios_reprogramacoes`.

O backend é a autoridade para centavos, permissões, status, pagamentos, estornos, datas e concorrência. Não duplicar essas regras como lógica decisória no Vue.

As views P03G de detalhe `conta.blade.php` e `receber-show.blade.php` permanecem intactas nesta integração. A exposição visual dos contratos novos será feita pelo agente frontend.
