<?php

namespace App\Actions\OrdemServico;

use App\Models\OrdemServico;
use App\Models\Nota;
use App\Services\Nota\ReconciliarOsCanceladas;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class CancelarOrdemServico
{
    public function execute(
        OrdemServico $ordemServico
    ): OrdemServico {
        return DB::transaction(function () use (
            $ordemServico
        ) {
            // Ordem de locks igual a finalizacao/edicao: Nota antes da O.S.
            $nota = Nota::query()->lockForUpdate()->findOrFail($ordemServico->nota_id);
            $ordemServico = OrdemServico::query()
                ->lockForUpdate()
                ->findOrFail($ordemServico->id);

            if ($ordemServico->status !== 'aberta') {
                throw new InvalidArgumentException(
                    'Somente ordens de serviço abertas podem ser canceladas.'
                );
            }

            if ((int) $ordemServico->nota_id !== (int) $nota->id || $nota->status !== 'Aberto') {
                throw new InvalidArgumentException('Somente O.S. de Nota aberta pode ser cancelada isoladamente.');
            }
            if ($nota->itens()->where('itemable_type', OrdemServico::class)
                    ->where('itemable_id', $ordemServico->id)->count() !== 1) {
                throw new InvalidArgumentException('Vinculo da O.S. inconsistente; cancelamento bloqueado.');
            }
            // Primeiro regulariza eventual legado, depois exclui somente a nova O.S.
            $reconciliar = app(ReconciliarOsCanceladas::class);
            $reconciliar->execute($nota);
            $ordemServico->update([
                'status' => 'cancelada',
                'data_fechamento' => now(),
            ]);

            $reconciliar->execute($nota, (int) $ordemServico->id);

            return $ordemServico->fresh([
                'etapa',
            ]);
        });
    }
}
