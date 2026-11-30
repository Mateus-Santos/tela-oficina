<?php

namespace App\Actions\Anexo;

use App\Models\Anexo;
use App\Models\AnexoVinculo;
use App\Models\Nota;
use App\Services\Anexo\LimparArquivosPendentes;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ExcluirAnexo
{
    public function __construct(private LimparArquivosPendentes $limpador) {}

    public function execute(AnexoVinculo $vinculo): void
    {
        DB::transaction(function () use ($vinculo) {
            $referencia = AnexoVinculo::query()->findOrFail($vinculo->id);
            if ($referencia->vinculavel_type === Nota::class) {
                $nota = Nota::query()->lockForUpdate()->findOrFail($referencia->vinculavel_id);
                if ($nota->status !== 'Aberto') {
                    throw ValidationException::withMessages(['nota' => 'Nota encerrada: anexos bloqueados.']);
                }
            }
            $ref = AnexoVinculo::query()->lockForUpdate()->findOrFail($vinculo->id);
            if ($ref->vinculavel_type !== $referencia->vinculavel_type ||
                $ref->vinculavel_id !== $referencia->vinculavel_id) {
                abort(409, 'Vinculo alterado durante a operacao.');
            }
            $anexo = Anexo::query()->lockForUpdate()->findOrFail($ref->anexo_id);
            $ref->delete();
            DB::table('anexos_seguranca_eventos')->insert([
                'anexo_id' => $anexo->id,
                'vinculo_id' => $ref->id,
                'usuario_id' => auth()->id(),
                'evento' => 'vinculo_excluido',
                'created_at' => now(),
            ]);
            if (!$anexo->vinculos()->exists()) {
                $this->limpador->programar($anexo, 'exclusao');
                $anexo->delete();
            }
        });
    }
}
