<?php

namespace App\Actions\Compra;

use App\Actions\Estoque\RegistrarSaida;
use App\Models\Compra;
use App\Models\MovimentacaoEstoque;
use App\Support\Estoque\Quantidade;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class EstornarCompra
{
    public function __construct(
        private RegistrarSaida $registrarSaida,
        private ReverterDevolucoesNaCancelacao $reverterDevolucoes
    ) {
    }

    public function execute(Compra $compra): Compra
    {
        return DB::transaction(function () use ($compra) {
            $compra = Compra::query()
                ->lockForUpdate()
                ->with('itens.produto')
                ->findOrFail($compra->id);

            if ($compra->estaCancelada()) {
                throw new InvalidArgumentException('A compra já está cancelada.');
            }

            if (!$compra->estaAprovada()) {
                throw new InvalidArgumentException('Somente compras aprovadas podem ser estornadas.');
            }

            // As devolucoes serao compensadas na mesma transacao.
            // Nunca remover documentos ou baixar em duplicidade unidades devolvidas.
            if ($compra->itens->isEmpty()) {
                throw new InvalidArgumentException('A compra não possui itens para estorno.');
            }

            // Um estorno de estoque não deve deixar uma conta a pagar ativa
            // vinculada a uma compra cancelada. O financeiro é tratado à parte.
            $temFinanceiroAtivo = $compra->contaPagar()
                ->where('status', '!=', 'cancelada')
                ->exists()
                || $compra->contasPagar()
                    ->where('contas_pagar.status', '!=', 'cancelada')
                    ->exists();

            if ($temFinanceiroAtivo) {
                throw new InvalidArgumentException(
                    'A compra possui conta a pagar ativa vinculada. Regularize ou cancele o vínculo financeiro antes de cancelar/estornar a compra.'
                );
            }

            // Compensa as saidas das devolucoes e cancela logicamente seus
            // documentos antes de estornar a entrada original integral.
            $this->reverterDevolucoes->execute($compra);

            $entradasEncontradas = 0;

            foreach ($compra->itens as $item) {
                // Itens conferidos com zero aceito nunca tiveram entrada para estornar.
                if ($item->quantidade_conferida !== null
                    && Quantidade::milessimos((string) ($item->quantidade_aceita ?? $item->quantidade_conferida)) === 0) {
                    continue;
                }
                $entradas = MovimentacaoEstoque::query()
                    ->where('tipo', 'entrada')
                    ->where('origem_type', $item->getMorphClass())
                    ->where('origem_id', $item->id)
                    ->lockForUpdate()->get();

                if ($entradas->count() !== 1) {
                    throw new InvalidArgumentException(
                        "O item '{$item->descricao}' não possui entrada de estoque para estornar. Verifique a integridade da compra."
                    );
                }

                $entrada = $entradas->first();
                $entradasEncontradas++;

                $estornoExistente = MovimentacaoEstoque::query()
                    ->where('tipo', 'saida')
                    ->where('origem_type', $item->getMorphClass())
                    ->where('origem_id', $item->id)
                    ->exists();

                if ($estornoExistente) {
                    throw new InvalidArgumentException(
                        "O item '{$item->descricao}' já possui um estorno de estoque."
                    );
                }

                if (!$item->produto) {
                    throw new InvalidArgumentException(
                        "O produto do item '{$item->descricao}' não foi encontrado."
                    );
                }

                $this->registrarSaida->execute(
                    produto: $item->produto,
                    quantidade: (string) $entrada->quantidade,
                    valorUnitario: $entrada->valor_unitario !== null
                        ? (float) $entrada->valor_unitario
                        : null,
                    origem: $item,
                    observacoes: "Estorno da entrada da Compra #{$compra->id}, item #{$item->id}."
                );
            }

            if ($entradasEncontradas === 0) {
                throw new InvalidArgumentException(
                    'Não existem entradas de estoque registradas para esta compra.'
                );
            }

            // Preserva a chave no historico, libera UNIQUE ativo no mesmo UPDATE.
            $compra->forceFill([
                'status' => Compra::STATUS_CANCELADA,
                'chave_nf_cancelada' => $compra->chave_nf,
                'chave_nf' => null,
            ])->save();

            return $compra->fresh();
        }, 3);
    }
}
