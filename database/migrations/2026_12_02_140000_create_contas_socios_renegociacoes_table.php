<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('contas_socios_renegociacoes', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('conta_pagar_socio_id')->nullable()
                ->constrained('contas_pagar_socios', 'id', 'csr_pagar_fk')->restrictOnDelete();
            $t->foreignId('conta_receber_socio_id')->nullable()
                ->constrained('contas_receber_socios', 'id', 'csr_receber_fk')->restrictOnDelete();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->decimal('valor_anterior', 12, 2);
            $t->decimal('valor_novo', 12, 2);
            $t->decimal('valor_liquidado', 12, 2);
            $t->json('parcelas_antes_depois');
            $t->string('motivo', 500);
            $t->timestamps();
            $t->index(['conta_pagar_socio_id', 'created_at'], 'csr_pagar_data_idx');
            $t->index(['conta_receber_socio_id', 'created_at'], 'csr_receber_data_idx');
        });
    }
    public function down(): void
    {
        if (DB::table('contas_socios_renegociacoes')->exists()) {
            throw new RuntimeException('Rollback bloqueado: existem reajustes financeiros auditados.');
        }
        Schema::dropIfExists('contas_socios_renegociacoes');
    }
};
