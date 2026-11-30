<?php

namespace App\Console\Commands;

use App\Services\Anexo\LimparArquivosPendentes;
use Illuminate\Console\Command;

final class LimparArquivosAnexosPendentes extends Command
{
    protected $signature = 'anexos:limpar-pendentes {--limite=100}';
    protected $description = 'Expurga arquivos privados de anexos sem referencias, apos commit';

    public function handle(LimparArquivosPendentes $servico): int
    {
        $limite = (int) $this->option('limite');
        if ($limite < 1 || $limite > 1000) {
            $this->error('Limite fora da faixa 1..1000.');
            return self::FAILURE;
        }
        $resultado = $servico->limparLote($limite);
        $this->line('Analisados: '.$resultado['analisados'].'; limpos: '.$resultado['limpos']);
        return $resultado['analisados'] === $resultado['limpos']
            ? self::SUCCESS : self::FAILURE;
    }
}
