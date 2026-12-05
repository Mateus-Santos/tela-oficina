<?php

namespace App\Console\Commands;

use App\Models\Nota;
use App\Services\Nota\ReconciliarOsCanceladas;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;

final class ReconciliarOsCanceladasNotas extends Command
{
    protected $signature = 'notas:reconciliar-os-canceladas {--nota= : ID de uma Nota} {--aplicar : Regularizar somente a Nota aberta informada}';
    protected $description = 'Audita O.S. canceladas e corrige total legado de uma Nota aberta, sem excluir historico';

    public function handle(ReconciliarOsCanceladas $acao): int
    {
        $id = $this->option('nota');
        if ($id !== null && (!ctype_digit((string) $id) || (int) $id <= 0)) {
            $this->error('Informe ID positivo.'); return self::FAILURE;
        }
        if ($this->option('aplicar') && $id === null) {
            $this->error('Aplicacao exige --nota=ID. Sem alteracao em lote.'); return self::FAILURE;
        }
        $query = Nota::query()->whereHas('itensCancelados')->when($id !== null, fn ($q) => $q->whereKey((int) $id));
        if ($this->option('aplicar')) {
            $nota = $query->first();
            if (!$nota || $nota->status !== 'Aberto') {
                $this->error('Nota inexistente, sem canceladas, ou encerrada. Nenhuma escrita.'); return self::FAILURE;
            }
            try {
                $resultado = $acao->execute($nota);
                $this->info("NOTA={$resultado->id} TOTAL_CORRIGIDO={$resultado->total} HISTORICO_PRESERVADO");
                return self::SUCCESS;
            } catch (ValidationException $e) {
                $this->error(implode(' | ', array_merge(...array_values($e->errors()))));
                return self::FAILURE;
            }
        }
        $total = 0;
        $query->with(['itens.itemable', 'contaReceber'])->chunkById(100, function ($notas) use (&$total) {
            foreach ($notas as $nota) {
                $total++;
                $cobravel = $nota->totaisParaCobranca()['total'];
                $this->line(sprintf('NOTA=%d STATUS=%s OS_CANCELADAS=%d TOTAL_GRAVADO=%.2f TOTAL_COBRAVEL=%.2f CONTA=%s',
                    $nota->id, $nota->status, $nota->historicoOsCanceladas()->count(), $nota->total, $cobravel,
                    $nota->contaReceber ? $nota->contaReceber->id : 'nenhuma'));
            }
        });
        $this->info("AUDITORIA_SOMENTE_LEITURA NOTAS={$total}");
        return self::SUCCESS;
    }
}
