<?php

namespace App\Services\Anexo;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Process\Process;
use Throwable;

/**
 * Arquivo original nunca fica no caminho publicado pela API.
 * Quarentena e o destino final ficam no mesmo disco PRIVADO.
 * Hash original e hash final sao independentes; PDF/XML sao imutaveis.
 */
final class PrepararArquivoSeguro
{
    /** @return array{arquivo:string,nome_original:string,mime_type:string,tamanho:int,sha256_original:string,sha256_armazenado:string,status_inspecao:string,sanitizado:bool} */
    public function preparar(UploadedFile $upload): array
    {
        $origem = $upload->getRealPath();
        if (!$origem || !is_file($origem) || !is_readable($origem)) $this->rejeitar('Arquivo inacessivel.');
        $shaOriginal = hash_file('sha256', $origem);
        if (!$shaOriginal) $this->rejeitar('Falha ao conferir integridade do arquivo.');

        $ext = strtolower((string) $upload->getClientOriginalExtension());
        if ($ext === 'jpeg') $ext = 'jpg';
        if (!in_array($ext, ['pdf', 'jpg', 'png', 'webp', 'xml'], true)) $this->rejeitar('Formato de arquivo nao permitido.');

        // Nunca usar o nome original como caminho fisico.
        $nomeOriginal = $this->nomeSeguro($upload->getClientOriginalName());
        $disco = Storage::disk('private');
        $quarentena = 'anexos_quarentena/'.(string) Str::uuid().'.'.$ext;
        $processado = null;
        $final = null;
        $sanitizado = false;
        $status = 'nao_inspecionado';
        try {
            $salvo = $upload->storeAs('anexos_quarentena', basename($quarentena), 'private');
            if ($salvo !== $quarentena || !$disco->exists($quarentena)) {
                $this->rejeitar('Falha ao receber arquivo na area privada.');
            }
            $path = $disco->path($quarentena);
            if ((bool) config('anexos_seguranca.validacao_estrita', false)) {
                $this->validarConteudo($path, $ext);
            }

            // Inspecionar o original primeiro, inclusive se a imagem sera reconstruida.
            $status = $this->antimalware($path);
            $candidato = $quarentena;
            if (in_array($ext, ['jpg', 'png', 'webp'], true) &&
                (bool) config('anexos_seguranca.sanitizar_imagens', true)) {
                $processado = 'anexos_quarentena/'.(string) Str::uuid().'.'.$ext;
                $this->reconstruirImagem($path, $disco->path($processado), $ext);
                $sanitizado = true;
                $candidato = $processado;
                // Sanitizacao nao substitui varredura antimalware.
                $status = $this->antimalware($disco->path($candidato));
            }
            $destino = 'anexos/'.(string) Str::uuid().'.'.$ext;
            if (!$disco->move($candidato, $destino)) $this->rejeitar('Falha ao guardar documento privado.');
            $final = $destino;
            $hashArmazenado = hash_file('sha256', $disco->path($final));
            if (!$hashArmazenado) $this->rejeitar('Falha na verificacao SHA-256 do arquivo armazenado.');
            $tamanho = $disco->size($final);
            if ($tamanho <= 0 || $tamanho > 2 * 1024 * 1024) {
                $this->rejeitar('Arquivo final excede o tamanho permitido.');
            }
            return [
                'arquivo' => $final,
                'nome_original' => $nomeOriginal,
                'mime_type' => match ($ext) {
                    'pdf' => 'application/pdf', 'xml' => 'application/xml',
                    'jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp',
                },
                'tamanho' => $tamanho,
                'sha256_original' => $shaOriginal,
                'sha256_armazenado' => $hashArmazenado,
                'status_inspecao' => $status,
                'sanitizado' => $sanitizado,
            ];
        } catch (Throwable $e) {
            if ($final !== null && $disco->exists($final)) $disco->delete($final);
            throw $e;
        } finally {
            if ($disco->exists($quarentena)) $disco->delete($quarentena);
            if ($processado !== null && $disco->exists($processado)) $disco->delete($processado);
        }
    }

    private function nomeSeguro(string $nome): string
    {
        $nome = basename(str_replace('\\', '/', $nome));
        $nome = preg_replace('/[\x00-\x1F\x7F<>:"\\/\\|?*]/u', '_', $nome) ?? 'documento';
        $nome = trim($nome, " .\t\n\r");
        $nome = mb_substr($nome, 0, 170);
        return $nome !== '' ? $nome : 'documento';
    }

    private function validarConteudo(string $path, string $ext): void
    {
        if ($ext === 'pdf') {
            $fp = fopen($path, 'rb');
            if (!$fp) $this->rejeitar('PDF ilegivel.');
            try {
                $cabecalho = fread($fp, 5);
                fseek($fp, -min(filesize($path), 4096), SEEK_END);
                $rodape = stream_get_contents($fp);
            } finally { fclose($fp); }
            if ($cabecalho !== '%PDF-' || !str_contains((string) $rodape, '%%EOF')) {
                $this->rejeitar('PDF sem estrutura minima valida.');
            }
            return;
        }
        if ($ext === 'xml') {
            // Nenhuma DTD/entidade externa; protege documentos fiscais assinados.
            $bytes = file_get_contents($path);
            if ($bytes === false || preg_match('/<!DOCTYPE|<!ENTITY/i', $bytes)) {
                $this->rejeitar('XML contem declaracoes inseguras.');
            }
            $xml = new \XMLReader();
            $anterior = libxml_use_internal_errors(true);
            try {
                if (!$xml->open($path, null, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)) {
                    $this->rejeitar('XML invalido.');
                }
                $xml->setParserProperty(\XMLReader::SUBST_ENTITIES, false);
                $xml->setParserProperty(\XMLReader::LOADDTD, false);
                $nos = 0;
                while ($xml->read()) {
                    if ($xml->nodeType === \XMLReader::DOC_TYPE || ++$nos > 100_000) {
                        $this->rejeitar('XML excede os limites seguros.');
                    }
                }
                if (libxml_get_errors()) $this->rejeitar('XML estruturalmente invalido.');
            } finally {
                $xml->close(); libxml_clear_errors(); libxml_use_internal_errors($anterior);
            }
            return;
        }
        $this->dimensoesSeguras($path, $ext);
    }

    private function dimensoesSeguras(string $path, string $ext): array
    {
        $info = @getimagesize($path);
        $tipo = match ($ext) { 'jpg' => IMAGETYPE_JPEG, 'png' => IMAGETYPE_PNG, 'webp' => IMAGETYPE_WEBP };
        if (!$info || $info[2] !== $tipo) $this->rejeitar('Imagem invalida ou extensao divergente.');
        [$largura, $altura] = $info;
        if ($largura < 1 || $altura < 1 ||
            $largura > (int) config('anexos_seguranca.max_lado', 8000) ||
            $altura > (int) config('anexos_seguranca.max_lado', 8000) ||
            $largura * $altura > (int) config('anexos_seguranca.max_pixels', 20_000_000)) {
            $this->rejeitar('Imagem com dimensoes excessivas.');
        }
        return [$largura, $altura];
    }

    private function reconstruirImagem(string $entrada, string $saida, string $ext): void
    {
        $this->dimensoesSeguras($entrada, $ext);
        if (!extension_loaded('gd')) $this->rejeitar('Processador de imagens indisponivel.');
        $imagem = match ($ext) {
            'jpg' => @imagecreatefromjpeg($entrada),
            'png' => @imagecreatefrompng($entrada),
            'webp' => @imagecreatefromwebp($entrada),
        };
        if (!$imagem instanceof \GdImage) $this->rejeitar('Nao foi possivel decodificar imagem.');
        try {
            // JPEG: preservar orientacao visual antes de descartar EXIF.
            if ($ext === 'jpg' && function_exists('exif_read_data')) {
                $exif = @exif_read_data($entrada);
                $o = is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;
                if (in_array($o, [2, 4, 5, 7], true)) imageflip($imagem, in_array($o, [2, 5, 7], true) ? IMG_FLIP_HORIZONTAL : IMG_FLIP_VERTICAL);
                $angulo = match ($o) {3 => 180, 5, 6 => 270, 7, 8 => 90, default => 0};
                if ($angulo) {
                    $rot = imagerotate($imagem, $angulo, 0);
                    if ($rot instanceof \GdImage) { imagedestroy($imagem); $imagem = $rot; }
                }
            }
            if ($ext === 'png' || $ext === 'webp') {
                imagealphablending($imagem, false);
                imagesavealpha($imagem, true);
            }
            $ok = match ($ext) {
                'jpg' => imagejpeg($imagem, $saida, 88),
                'png' => imagepng($imagem, $saida, 6),
                'webp' => imagewebp($imagem, $saida, 85),
            };
            if (!$ok || !is_file($saida) || filesize($saida) <= 0) $this->rejeitar('Falha ao reprocessar a imagem.');
        } finally { imagedestroy($imagem); }
    }

    private function antimalware(string $caminho): string
    {
        $modo = (string) config('anexos_seguranca.antimalware', 'desativado');
        if ($modo === 'desativado') return 'nao_inspecionado';
        if ($modo !== 'obrigatorio') $this->rejeitar('Configuracao antimalware invalida.');
        $bin = (string) config('anexos_seguranca.clamdscan_binario', '/usr/bin/clamdscan');
        if (!str_starts_with($bin, '/') || !is_executable($bin)) {
            $this->rejeitar('Inspecao antimalware indisponivel; upload bloqueado.');
        }
        $processo = new Process([$bin, '--no-summary', $caminho]);
        $processo->setTimeout((int) config('anexos_seguranca.clamdscan_timeout', 25));
        try { $processo->run(); }
        catch (Throwable $e) { $this->rejeitar('Inspecao antimalware indisponivel; upload bloqueado.'); }
        // 0=limpo; 1=virus; 2=erro operacional. Falhar fechado nos dois casos.
        if ($processo->getExitCode() !== 0) {
            $this->rejeitar('Arquivo nao aprovado pela verificacao de seguranca.');
        }
        return 'limpo';
    }

    private function rejeitar(string $msg): never
    {
        throw ValidationException::withMessages(['arquivo' => $msg]);
    }
}
