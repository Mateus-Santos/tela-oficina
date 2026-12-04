<?php
// Gate estrito de migrations da release S01-S05. So leitura antes/depois do migrate.
declare(strict_types=1);

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

require __DIR__ . '/../../vendor/autoload.php';
$app = require __DIR__ . '/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$modo = $argv[1] ?? '';
if (!in_array($modo, ['antes', 'depois'], true) || !app()->environment('production')) {
    fwrite(STDERR, "BLOQUEADO: modo/ambiente inesperado para migration release.\n");
    exit(70);
}
if ((DB::selectOne('SELECT DATABASE() AS nome')->nome ?? null) !== 'jaime_automotivo') {
    fwrite(STDERR, "BLOQUEADO: nome do banco nao corresponde a jaime_automotivo.\n");
    exit(71);
}
if (!Schema::hasTable('migrations') || !Schema::hasTable('anexos')) {
    fwrite(STDERR, "BLOQUEADO: schema base inesperado.\n");
    exit(72);
}
$migrator = app('migrator');
$files = $migrator->getMigrationFiles([database_path('migrations')]);
$applied = DB::table('migrations')->pluck('migration')->all();
$pending = array_values(array_diff(array_keys($files), $applied));
sort($pending);
// SOS_RELEASE_S01S02_ALLOWLIST_20261202: permite somente migrations auditadas.
$allowed = [
    '2026_11_28_180000_add_seguranca_to_anexos',
    '2026_12_02_140000_create_contas_socios_renegociacoes_table',
    '2026_12_02_150000_socios_s02_reprogramacao_segura',
];
if ($modo === 'antes') {
    $unexpected = array_values(array_diff($pending, $allowed));
    if ($unexpected !== []) {
        fwrite(STDERR, 'BLOQUEADO: migrations pendentes fora da allowlist: '.implode(', ', $unexpected)."\n");
        exit(73);
    }
} elseif ($pending !== []) {
    fwrite(STDERR, 'BLOQUEADO: migrations permanecem pendentes: '.implode(', ', $pending)."\n");
    exit(74);
}
if ($modo === 'depois') {
    $columns = ['sha256_original', 'sha256_armazenado', 'status_inspecao', 'sanitizado'];
    if (!Schema::hasColumns('anexos', $columns)
        || !Schema::hasTable('anexos_seguranca_eventos')
        || !Schema::hasTable('anexos_exclusoes_pendentes')) {
        fwrite(STDERR, "BLOQUEADO: schema de seguranca de anexos incompleto.\n");
        exit(75);
    }
    if (!Schema::hasTable('contas_socios_renegociacoes')
        || !Schema::hasTable('parcelas_socios_reprogramacoes')
        || !Schema::hasColumn('parcelas_contas_pagar_socios', 'arquivada_em')
        || !Schema::hasColumn('parcelas_contas_receber_socios', 'arquivada_em')) {
        fwrite(STDERR, "BLOQUEADO: schema financeiro S01/S02 incompleto.\n");
        exit(76);
    }
}
echo 'GATE_MIGRATIONS_'.strtoupper($modo).'_OK; PENDENTES='.count($pending).PHP_EOL;
