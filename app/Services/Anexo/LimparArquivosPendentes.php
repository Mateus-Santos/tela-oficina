<?php

namespace App\Services\Anexo;

use App\Models\Anexo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

/**
 * Apaga somente arquivos que deixaram de ter qualquer referencia no banco.
 * Registros pendentes sao transacionais. Uma falha de disco vira pendencia
 * recuperavel, jamais um registro ativo apontando para um arquivo eliminado.
 */
final class LimparArquivosPendentes
{
    public function programar(Anexo $anexo, string $motivo): void
    {
        if (!$anexo->arquivo || !preg_match('~^anexos/[a-zA-Z0-9_.\-]+$~D', $anexo->arquivo)) {
            throw new RuntimeException('Caminho de anexo invalido para exclusao automatica.');
        }

        // Outbox duravel: apenas enfileirar aqui, DENTRO da transacao SQL.
        // A limpeza fisica acontece EXCLUSIVAMENTE em processo CLI separado,
        // que nao enxerga pendencias nao commitadas. Nao usar afterCommit:
        // o gerenciador de transacoes do Laravel nos testes pode adiantar
        // callbacks apos o commit de uma transacao aninhada.
        if (!DB::table('anexos_exclusoes_pendentes')->insert([
            'arquivo' => $anexo->arquivo,
            'sha256_armazenado' => $anexo->sha256_armazenado,
            'motivo' => $motivo,
            'created_at' => now(),
        ])) {
            throw new RuntimeException('Falha ao registrar limpeza pendente de anexo.');
        }
    }

    public function limpar(int $id): bool
    {
        try {
            $pendente = DB::table('anexos_exclusoes_pendentes')->where('id', $id)->first();
            if (!$pendente) return true;
            $arquivo = (string) $pendente->arquivo;
            if (!preg_match('~^anexos/[a-zA-Z0-9_.\-]+$~D', $arquivo)) {
                throw new RuntimeException('Caminho pendente invalido.');
            }
            if (Anexo::query()->where('arquivo', $arquivo)->exists()) {
                // Novo registro com mesmo caminho? Nunca remover arquivo em uso.
                return false;
            }
            $disk = Storage::disk('private');
            if ($disk->exists($arquivo)) {
                $hash = hash_file('sha256', $disk->path($arquivo));
                if ($pendente->sha256_armazenado !== null &&
                    (!$hash || !hash_equals((string) $pendente->sha256_armazenado, $hash))) {
                    throw new RuntimeException('Integridade divergente; nao remover arquivo.');
                }
                if (!$disk->delete($arquivo)) {
                    throw new RuntimeException('Nao foi possivel apagar o arquivo privado.');
                }
            }
            DB::table('anexos_exclusoes_pendentes')->where('id', $id)->delete();
            return true;
        } catch (Throwable $e) {
            Log::warning('Exclusao de anexo pendente de recuperacao.', [
                'pendencia_id' => $id,
                'tipo' => get_class($e),
            ]);
            return false;
        }
    }

    public function limparLote(int $limite = 100): array
    {
        $ids = DB::table('anexos_exclusoes_pendentes')
            ->orderBy('id')->limit(min(max($limite, 1), 1000))->pluck('id');
        $ok = 0;
        foreach ($ids as $id) if ($this->limpar((int) $id)) $ok++;
        return ['analisados' => $ids->count(), 'limpos' => $ok];
    }
}
