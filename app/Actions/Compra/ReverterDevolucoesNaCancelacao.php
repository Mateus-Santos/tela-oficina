<?php

namespace App\Actions\Compra;

use App\Actions\Estoque\RegistrarEntrada;
use App\Models\Compra;
use App\Models\CompraConciliacaoEfetivacao;
use App\Models\ContaPagar;
use App\Models\MovimentacaoEstoque;
use App\Support\Estoque\Quantidade;
use InvalidArgumentException;

/**
 * Compensacao auditavel das devolucoes ao cancelar a compra.
 * DEVE ser executada dentro da transacao e sob o lock da Compra mantidos pelo chamador.
 * Nao exclui documentos, movimentacoes, pagamentos ou registros fiscais.
 */
final class ReverterDevolucoesNaCancelacao
{
    public function __construct(private RegistrarEntrada $registrarEntrada)
    {
    }

    public function execute(Compra $compra): int
    {
        if (CompraConciliacaoEfetivacao::query()->where('compra_id', $compra->id)->exists()) {
            throw new InvalidArgumentException(
                'Cancelamento bloqueado: existe conciliacao D03 efetivada. Regularize o abatimento, credito ou reembolso antes de cancelar a compra.'
            );
        }

        $contaIds = $compra->contasPagar()->pluck('contas_pagar.id')->all();
        $contaLegada = $compra->contaPagar()->value('id');
        if ($contaLegada !== null) {
            $contaIds[] = (int) $contaLegada;
        }
        if ($contaIds !== [] && ContaPagar::query()
            ->whereIn('id', array_unique($contaIds))
            ->whereHas('pagamentos')->exists()) {
            throw new InvalidArgumentException(
                'Cancelamento bloqueado: existe historico de pagamentos em conta vinculada. Concilie o financeiro antes de cancelar.'
            );
        }

        $devolucoes = $compra->devolucoes()
            ->reorder('id')
            ->lockForUpdate()
            ->with('itens')
            ->get();
        if ($devolucoes->isEmpty()) {
            return 0;
        }

        // D04 pode ter reduzido conta/parcelas antes do cancelamento da conta.
        // Mesmo uma conta hoje 'cancelada' continua sendo historico financeiro.
        // Nao desativar o abatimento sem conciliacao desse historico anterior.
        if ($contaIds !== [] && $devolucoes->contains(
            fn ($devolucao) => $devolucao->modalidade === 'documental'
                && $devolucao->situacao_financeira === 'aplicada'
        )) {
            throw new InvalidArgumentException(
                'Cancelamento bloqueado: devolucao documental D04 aplicada possui vinculo financeiro historico, inclusive conta cancelada. Concilie a conta e as parcelas antes de cancelar a compra.'
            );
        }

        $itensCompra = $compra->itens()->with('produto')->get()->keyBy('id');
        $compensacoes = [];

        // Primeiro valida TODO o historico, antes de qualquer escrita.
        foreach ($devolucoes as $devolucao) {
            if ($devolucao->status !== 'efetivada'
                || !in_array($devolucao->modalidade, ['operacional', 'documental'], true)
                || $devolucao->itens->isEmpty()) {
                throw new InvalidArgumentException(
                    "Devolucao #{$devolucao->id} tem estado inconsistente. Regularize o historico antes de cancelar."
                );
            }
            foreach ($devolucao->itens as $linha) {
                $item = $itensCompra->get((int) $linha->compra_item_id);
                if ($item === null
                    || (int) $item->produto_id !== (int) $linha->produto_id
                    || Quantidade::milessimos((string) $linha->quantidade) <= 0) {
                    throw new InvalidArgumentException(
                        "Item da devolucao #{$devolucao->id} nao corresponde a compra original."
                    );
                }

                $movimentos = MovimentacaoEstoque::query()
                    ->where('origem_type', $linha->getMorphClass())
                    ->where('origem_id', $linha->id)
                    ->lockForUpdate()
                    ->get();
                if ($linha->modalidade === 'recusado' && $devolucao->modalidade === 'documental') {
                    if ($linha->movimentacao_estoque_id !== null || $movimentos->isNotEmpty()) {
                        throw new InvalidArgumentException(
                            "Devolucao #{$devolucao->id} recusada possui movimento inesperado de estoque."
                        );
                    }
                    continue;
                }
                if ($linha->modalidade !== 'estoque' || $item->produto === null
                    || $linha->movimentacao_estoque_id === null || $movimentos->count() !== 1) {
                    throw new InvalidArgumentException(
                        "Movimento da devolucao #{$devolucao->id} ausente ou inconsistente."
                    );
                }
                $saida = $movimentos->first();
                if ((int) $saida->id !== (int) $linha->movimentacao_estoque_id
                    || $saida->tipo !== 'saida'
                    || (int) $saida->produto_id !== (int) $linha->produto_id
                    || Quantidade::milessimos((string) $saida->quantidade)
                        !== Quantidade::milessimos((string) $linha->quantidade)) {
                    throw new InvalidArgumentException(
                        "Movimento da devolucao #{$devolucao->id} diverge do documento original."
                    );
                }
                $compensacoes[] = [$linha, $item->produto, $saida];
            }
        }

        // Compensa as saidas historicas sem apagar sua trilha de auditoria.
        // O estorno integral das entradas de compra sera feito pelo chamador.
        foreach ($compensacoes as [$linha, $produto, $saida]) {
            $this->registrarEntrada->execute(
                produto: $produto,
                quantidade: (string) $linha->quantidade,
                valorUnitario: $saida->valor_unitario === null ? null : (float) $saida->valor_unitario,
                origem: $linha,
                observacoes: "Compensacao de devolucao #{$linha->compra_devolucao_id} na cancelacao da Compra #{$compra->id}; saida original #{$saida->id}."
            );
        }
        foreach ($devolucoes as $devolucao) {
            // Status financeiro historico fica preservado. 'efetivada' deixa de
            // contar em saldos e abatimentos quando a devolucao e cancelada.
            $devolucao->update(['status' => 'cancelada']);
        }

        return $devolucoes->count();
    }
}
