<?php

namespace App\Actions\Anexo;

use App\Models\Anexo;
use App\Models\AnexoVinculo;
use App\Models\Nota;
use App\Services\Anexo\LimparArquivosPendentes;
use App\Services\Anexo\PrepararArquivoSeguro;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

final class AtualizarAnexo
{
    public function __construct(
        private PrepararArquivoSeguro $preparador,
        private LimparArquivosPendentes $limpador
    ) {}

    public function execute(AnexoVinculo $vinculo, string $tipo, ?string $observacoes = null, ?UploadedFile $arquivo = null): AnexoVinculo
    {
        $preparado = $arquivo ? $this->preparador->preparar($arquivo) : null;
        try {
            return DB::transaction(function () use ($vinculo, $tipo, $observacoes, $preparado) {
                // Mesma ordem de lock utilizada na finalizacao de Nota.
                $referencia = AnexoVinculo::query()->findOrFail($vinculo->id);
                if ($referencia->vinculavel_type === Nota::class) {
                    $nota = Nota::query()->lockForUpdate()->findOrFail($referencia->vinculavel_id);
                    if ($nota->status !== 'Aberto') {
                        throw ValidationException::withMessages(['nota' => 'Nota encerrada: anexos bloqueados.']);
                    }
                }
                $ref = AnexoVinculo::query()->lockForUpdate()->findOrFail($vinculo->id);
                // Caso a relacao tenha mudado entre o pre-read e o lock, nao operar.
                if ($ref->vinculavel_type !== $referencia->vinculavel_type ||
                    $ref->vinculavel_id !== $referencia->vinculavel_id) {
                    abort(409, 'Vinculo alterado durante a operacao.');
                }
                $anexo = Anexo::query()->lockForUpdate()->findOrFail($ref->anexo_id);
                $ref->update(['tipo' => $tipo, 'observacoes' => $observacoes]);
                if ($preparado) {
                    $outros = $anexo->vinculos()->whereKeyNot($ref->id)->exists();
                    if ($outros) {
                        $novo = Anexo::create($preparado);
                        $ref->update(['anexo_id' => $novo->id]);
                    } else {
                        $anterior = clone $anexo;
                        $anexo->update($preparado);
                        // O caminho antigo so podera ser apagado APOS o commit externo.
                        $this->limpador->programar($anterior, 'substituicao');
                    }
                }
                DB::table('anexos_seguranca_eventos')->insert([
                    'anexo_id' => $ref->anexo_id,
                    'vinculo_id' => $ref->id,
                    'usuario_id' => auth()->id(),
                    'evento' => $preparado ? 'substituido' : 'metadata_alterada',
                    'created_at' => now(),
                ]);
                return $ref->fresh(['anexo', 'vinculavel']);
            });
        } catch (Throwable $e) {
            if ($preparado) Storage::disk('private')->delete($preparado['arquivo']);
            throw $e;
        }
    }
}
