<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('parcelas_contas_pagar_socios', function (Blueprint $t): void {
            $t->timestamp('arquivada_em')->nullable()->index('s02_pagar_arquivada_idx');
        });
        Schema::table('parcelas_contas_receber_socios', function (Blueprint $t): void {
            $t->timestamp('arquivada_em')->nullable()->index('s02_receber_arquivada_idx');
        });
        Schema::create('parcelas_socios_reprogramacoes', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('conta_pagar_socio_id')->nullable()
                ->constrained('contas_pagar_socios', 'id', 's02_reprog_pagar_fk')->restrictOnDelete();
            $t->foreignId('conta_receber_socio_id')->nullable()
                ->constrained('contas_receber_socios', 'id', 's02_reprog_receber_fk')->restrictOnDelete();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->decimal('valor_total', 12, 2);
            $t->decimal('valor_liquidado', 12, 2);
            $t->json('parcelas_antes');
            $t->json('parcelas_depois');
            $t->string('motivo', 500);
            $t->timestamps();
            $t->index(['conta_pagar_socio_id', 'created_at'], 's02_reprog_pagar_data_idx');
            $t->index(['conta_receber_socio_id', 'created_at'], 's02_reprog_receber_data_idx');
        });
    }

    public function down(): void
    {
        if (DB::table('parcelas_socios_reprogramacoes')->exists()
            || DB::table('parcelas_contas_pagar_socios')->whereNotNull('arquivada_em')->exists()
            || DB::table('parcelas_contas_receber_socios')->whereNotNull('arquivada_em')->exists()) {
            throw new RuntimeException('Rollback S02 bloqueado: existem reprogramações ou parcelas arquivadas.');
        }
        Schema::dropIfExists('parcelas_socios_reprogramacoes');
        Schema::table('parcelas_contas_pagar_socios', function (Blueprint $t): void {
            $t->dropIndex('s02_pagar_arquivada_idx');
            $t->dropColumn('arquivada_em');
        });
        Schema::table('parcelas_contas_receber_socios', function (Blueprint $t): void {
            $t->dropIndex('s02_receber_arquivada_idx');
            $t->dropColumn('arquivada_em');
        });
    }
};
