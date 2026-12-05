<?php

namespace App\Services\Nota;

use App\Actions\Financeiro\SincronizarContaReceberComNota;
use App\Models\Nota;
use App\Models\NotasItem;
use App\Models\OrdemServico;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Corrige somente a divergencia demonstravel causada pelas O.S. canceladas. */
final class ReconciliarOsCanceladas
{
    public function __construct(private CalculadorTotaisNota $calculador, private SincronizarContaReceberComNota $sincronizar) {}

    public function execute(Nota $nota, ?int $recemCancelada = null): Nota
    {
        return DB::transaction(function () use ($nota, $recemCancelada) {
            $nota = Nota::query()->lockForUpdate()->findOrFail($nota->id);
            $nota->load('itens.itemable');
            $historico = $nota->historicoOsCanceladas();
            if ($historico->isEmpty()) return $nota;
            $ativos = $nota->itensParaCobranca();
            $novos = $this->calculador->calcularItens($ativos);
            $totaisIguais = $this->iguais($nota, $novos);
            $conta = $nota->contaReceber()->lockForUpdate()->first();
            $contaDiverge = $conta && $conta->status !== 'cancelada'
                && $this->calculador->paraCentavos($conta->valor_original) !== $this->calculador->paraCentavos($novos['total']);
            if ($totaisIguais && !$contaDiverge) return $nota;
            if ($nota->status !== 'Aberto') {
                throw ValidationException::withMessages(['nota' => 'Nota encerrada com O.S. cancelada e total divergente. Exige revisao financeira; nao alteramos historico encerrado.']);
            }
            // Legado: total anterior deve corresponder aos itens originais. Em novo
            // cancelamento, deve corresponder aos ativos anteriores, incluindo esta O.S.
            $anteriores = $recemCancelada === null ? $nota->itens : $nota->itens->filter(
                fn (NotasItem $i) => !$i->osCancelada() || (int) $i->itemable_id === $recemCancelada
            );
            if ($recemCancelada !== null && !$historico->contains(fn (NotasItem $i) => (int) $i->itemable_id === $recemCancelada)) {
                throw ValidationException::withMessages(['nota' => 'O.S. recem cancelada nao localizada no historico.']);
            }
            $totaisAnteriores = $this->calculador->calcularItens($anteriores);
            if ((!$totaisIguais && !$this->iguais($nota, $totaisAnteriores))
                || ($contaDiverge && $this->calculador->paraCentavos($conta->valor_original) !== $this->calculador->paraCentavos($totaisAnteriores['total']))) {
                throw ValidationException::withMessages(['nota' => 'Nota possui divergencia adicional alem das O.S. canceladas. Revise e salve os itens validos antes de finalizar.']);
            }
            foreach ($nota->itens as $item) {
                $dados = $this->calculador->calcularItem($item->quantidade, $item->valor_unitario, $item->desconto);
                if (!$item->itemable || ($item->itemable_type === OrdemServico::class && (int) $item->itemable->nota_id !== (int) $nota->id)
                    || $this->calculador->paraCentavos($item->desconto) > $this->calculador->paraCentavos($dados['subtotal'])
                    || $item->valor_total === null || $this->calculador->paraCentavos($item->valor_total) !== $this->calculador->paraCentavos($dados['total'])) {
                    throw ValidationException::withMessages(['nota' => "Item #{$item->id} inconsistente. Revise a Nota antes de ajustar a cobranca."]);
                }
            }
            if ($conta && $this->calculador->paraCentavos($novos['total']) <= 0) {
                throw ValidationException::withMessages(['nota' => 'A Conta a Receber vinculada exige total positivo. Inclua o novo servico na Nota ou regularize a conta antes de prosseguir.']);
            }
            if (!$totaisIguais) $nota->update($novos);
            // Action existente usa locks, preserva recebimentos ativos e impede valor
            // zero/negativo em conta vinculada. Qualquer erro desfaz toda a alteracao.
            $this->sincronizar->execute($nota);
            return $nota->fresh();
        }, 3);
    }

    private function iguais(Nota $nota, array $totais): bool
    {
        foreach (['subtotal', 'desconto', 'total'] as $campo) {
            if ($nota->{$campo} === null || $this->calculador->paraCentavos($nota->{$campo}) !== $this->calculador->paraCentavos($totais[$campo])) return false;
        }
        return true;
    }
}
