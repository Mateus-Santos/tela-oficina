<?php

return [
    // Ativar somente depois de homologar os PDFs/XML reais do acervo.
    'validacao_estrita' => (bool) env('ANEXOS_VALIDACAO_ESTRITA', false),
    // Reconstroi imagens recebidas; GD indisponivel implica rejeitar a imagem.
    'sanitizar_imagens' => (bool) env('ANEXOS_SANITIZAR_IMAGENS', true),
    'max_pixels' => 20_000_000,
    'max_lado' => 8000,
    // 'desativado' ou 'obrigatorio'. Nunca usar 'opcional' que libera em falha.
    'antimalware' => env('ANEXOS_ANTIMALWARE', 'desativado'),
    'clamdscan_binario' => env('ANEXOS_CLAMDSCAN_BINARIO', '/usr/bin/clamdscan'),
    'clamdscan_timeout' => 25,
    'verificar_integridade_download' => true,
];
