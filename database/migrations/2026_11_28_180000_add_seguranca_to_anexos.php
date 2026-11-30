<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('anexos', function (Blueprint $table) {
            $table->char('sha256_original', 64)->nullable();
            $table->char('sha256_armazenado', 64)->nullable();
            $table->string('status_inspecao', 30)->nullable();
            $table->boolean('sanitizado')->default(false);
        });

        Schema::create('anexos_seguranca_eventos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('anexo_id')->nullable()->index();
            $table->unsignedBigInteger('vinculo_id')->nullable();
            $table->unsignedBigInteger('usuario_id')->nullable();
            $table->string('evento', 40);
            $table->timestamp('created_at')->useCurrent();
            $table->index(['anexo_id', 'created_at']);
        });

        Schema::create('anexos_exclusoes_pendentes', function (Blueprint $table) {
            $table->id();
            $table->string('arquivo', 255);
            $table->char('sha256_armazenado', 64)->nullable();
            $table->string('motivo', 40);
            $table->timestamp('created_at')->useCurrent();
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('anexos_exclusoes_pendentes');
        Schema::dropIfExists('anexos_seguranca_eventos');
        Schema::table('anexos', function (Blueprint $table) {
            $table->dropColumn(['sha256_original', 'sha256_armazenado', 'status_inspecao', 'sanitizado']);
        });
    }
};
