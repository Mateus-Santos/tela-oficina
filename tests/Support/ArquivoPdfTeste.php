<?php

namespace Tests\Support;

use Illuminate\Http\UploadedFile;

/** Um PDF pequeno, de verdade, em vez de um upload fake sem bytes. */
final class ArquivoPdfTeste
{
    public static function upload(string $nome = 'documento.pdf'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($nome, self::conteudo());
    }

    public static function conteudo(): string
    {
        $objetos = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 200 200] /Contents 4 0 R /Resources << >> >>',
            "<< /Length 0 >>\nstream\n\nendstream",
        ];
        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [];
        foreach ($objetos as $indice => $objeto) {
            $offsets[] = strlen($pdf);
            $pdf .= ($indice + 1)." 0 obj\n".$objeto."\nendobj\n";
        }
        $inicioXref = strlen($pdf);
        $pdf .= "xref\n0 5\n0000000000 65535 f \n";
        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }
        $pdf .= "trailer\n<< /Size 5 /Root 1 0 R >>\nstartxref\n".$inicioXref."\n%%EOF\n";
        return $pdf;
    }
}
