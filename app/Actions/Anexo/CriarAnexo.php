<?php

namespace App\Actions\Anexo;

use App\Models\Anexo;
use App\Models\AnexoVinculo;
use App\Models\Nota;
use App\Services\Anexo\PrepararArquivoSeguro;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

final class CriarAnexo
{
    public function __construct(private PrepararArquivoSeguro $preparador) {}

    public function execute(Model $anexavel, UploadedFile $arquivo, string $tipo, ?string $observacoes = null): Anexo
    {
        // Preparacao lenta FORA do lock do banco; sem qualquer URL publica.
        $preparado = $this->preparador->preparar($arquivo);
        try {
            return DB::transaction(function () use ($anexavel, $preparado, $tipo, $observacoes) {
                if ($anexavel instanceof Nota) {
                    $nota = Nota::query()->lockForUpdate()->findOrFail($anexavel->getKey());
                    if ($nota->status !== 'Aberto') {
                        throw ValidationException::withMessages(['nota' => 'Nota encerrada: anexos bloqueados.']);
                    }
                }
                $anexo = Anexo::create($preparado);
                $vinculo = AnexoVinculo::create([
                    'anexo_id' => $anexo->id,
                    'vinculavel_type' => $anexavel::class,
                    'vinculavel_id' => $anexavel->getKey(),
                    'tipo' => $tipo,
                    'observacoes' => $observacoes,
                ]);
                DB::table('anexos_seguranca_eventos')->insert([
                    'anexo_id' => $anexo->id,
                    'vinculo_id' => $vinculo->id,
                    'usuario_id' => auth()->id(),
                    'evento' => 'criado',
                    'created_at' => now(),
                ]);
                return $anexo;
            });
        } catch (Throwable $e) {
            Storage::disk('private')->delete($preparado['arquivo']);
            throw $e;
        }
    }
}
