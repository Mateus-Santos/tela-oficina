<?php

namespace Tests\Feature\Anexos;

use App\Models\Anexo;
use App\Models\AnexoVinculo;
use App\Models\Nota;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Support\ArquivoPdfTeste;
use Tests\TestCase;

final class AnexosSegurancaHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('private');
        config()->set('feux_notas.central_vue3', true);
        config()->set('anexos_seguranca.antimalware', 'desativado');
    }

    private function admin(): void
    {
        $this->actingAs(User::factory()->create(['perfil' => User::PERFIL_ADMIN, 'status' => true]));
    }

    private function nota(): Nota
    {
        return Nota::create(['tipo' => 'Venda', 'status' => 'Aberto']);
    }

    private function enviar(Nota $nota): Anexo
    {
        $this->post(route('notas.vue.anexos.store', $nota), [
            'tipo' => 'nf',
            'arquivo' => ArquivoPdfTeste::upload('seguro.pdf'),
        ], ['Accept' => 'application/json'])->assertCreated();
        return Anexo::query()->firstOrFail();
    }

    public function test_sha_original_e_armazenado_auditoria_e_nome_aleatorio(): void
    {
        $this->admin();
        $a = $this->enviar($this->nota());
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $a->sha256_original);
        $this->assertSame($a->sha256_original, $a->sha256_armazenado);
        $this->assertStringStartsWith('anexos/', $a->arquivo);
        $this->assertStringNotContainsString('seguro', $a->arquivo);
        $this->assertSame(hash_file('sha256', Storage::disk('private')->path($a->arquivo)), $a->sha256_armazenado);
        $this->assertDatabaseHas('anexos_seguranca_eventos', [
            'anexo_id' => $a->id, 'evento' => 'criado',
        ]);
        $this->assertSame('nao_inspecionado', $a->status_inspecao);
        $this->get(route('anexos.preview', $a))->assertOk()->assertDownload('seguro.pdf');
    }

    public function test_download_e_preview_bloqueados_quando_hash_diverge(): void
    {
        $this->admin();
        $a = $this->enviar($this->nota());
        Storage::disk('private')->put($a->arquivo, 'conteudo adulterado');
        $this->get(route('anexos.download', $a))->assertNotFound();
        $this->get(route('anexos.preview', $a))->assertNotFound();
    }

    public function test_nota_encerrada_bloqueia_action_mesmo_se_controller_tiver_estado_antigo(): void
    {
        $this->admin();
        $nota = $this->nota();
        $a = $this->enviar($nota);
        $v = $a->vinculos()->firstOrFail();
        $nota->update(['status' => 'Cancelado']);
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        app(\App\Actions\Anexo\ExcluirAnexo::class)->execute($v);
    }

    public function test_exclusao_em_transacao_nao_apaga_arquivo_antes_de_commit(): void
    {
        $this->admin();
        $a = $this->enviar($this->nota());
        $v = $a->vinculos()->firstOrFail();
        app(\App\Actions\Anexo\ExcluirAnexo::class)->execute($v);
        // A requisicao apenas enfileira. A limpeza fisica cabe ao comando CLI.
        Storage::disk('private')->assertExists($a->arquivo);
        $this->assertDatabaseHas('anexos_exclusoes_pendentes', ['arquivo' => $a->arquivo]);
        $this->artisan('anexos:limpar-pendentes')->assertExitCode(0);
        Storage::disk('private')->assertMissing($a->arquivo);
    }

    public function test_rollback_de_exclusao_preserva_registro_e_arquivo(): void
    {
        $this->admin();
        $a = $this->enviar($this->nota());
        $v = $a->vinculos()->firstOrFail();
        try {
            DB::transaction(function () use ($v) {
                app(\App\Actions\Anexo\ExcluirAnexo::class)->execute($v);
                throw new \RuntimeException('forcar rollback externo');
            });
            $this->fail('Rollback deveria propagar a excecao.');
        } catch (\RuntimeException $e) {
            $this->assertSame('forcar rollback externo', $e->getMessage());
        }
        $this->assertDatabaseHas('anexos', ['id' => $a->id]);
        $this->assertDatabaseHas('anexos_vinculos', ['id' => $v->id]);
        $this->assertDatabaseCount('anexos_exclusoes_pendentes', 0);
        Storage::disk('private')->assertExists($a->arquivo);
    }

    public function test_substituicao_conserva_hash_original_e_arquivo_ate_limpeza(): void
    {
        $this->admin();
        $nota = $this->nota();
        $anexo = $this->enviar($nota);
        $vinculo = $anexo->vinculos()->firstOrFail();
        $anterior = $anexo->arquivo;
        $this->patch(route('notas.vue.anexos.update', [$nota, $vinculo]), [
            'tipo' => 'comprovante',
            'arquivo' => ArquivoPdfTeste::upload('novo.pdf'),
        ], ['Accept' => 'application/json'])->assertOk();
        $novo = $vinculo->fresh()->anexo;
        $this->assertNotSame($anterior, $novo->arquivo);
        $this->assertSame(hash_file('sha256', Storage::disk('private')->path($novo->arquivo)), $novo->sha256_armazenado);
        Storage::disk('private')->assertExists($anterior);
        $this->assertDatabaseHas('anexos_exclusoes_pendentes', ['arquivo' => $anterior, 'motivo' => 'substituicao']);
        $this->artisan('anexos:limpar-pendentes')->assertExitCode(0);
        Storage::disk('private')->assertMissing($anterior);
    }

    public function test_inspecao_obrigatoria_falha_fechada_quando_scanner_ausente(): void
    {
        $this->admin();
        config()->set('anexos_seguranca.antimalware', 'obrigatorio');
        config()->set('anexos_seguranca.clamdscan_binario', '/scanner/inexistente/clamdscan');
        $nota = $this->nota();
        $this->post(route('notas.vue.anexos.store', $nota), [
            'tipo' => 'nf',
            'arquivo' => ArquivoPdfTeste::upload('teste.pdf'),
        ], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors('arquivo');
        $this->assertSame(0, Anexo::count());
        $this->assertEmpty(Storage::disk('private')->allFiles('anexos_quarentena'));
    }

    public function test_modo_estrito_rejeita_pdf_sem_assinatura(): void
    {
        $this->admin();
        config()->set('anexos_seguranca.validacao_estrita', true);
        $nota = $this->nota();
        $this->post(route('notas.vue.anexos.store', $nota), [
            'tipo' => 'nf',
            'arquivo' => UploadedFile::fake()->create('falso.pdf', 10, 'application/pdf'),
        ], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors('arquivo');
        $this->assertSame(0, Anexo::count());
    }

    public function test_imagem_reconstruida_tem_sha_final_e_dimensoes(): void
    {
        if (!extension_loaded('gd')) $this->markTestSkipped('GD indisponivel no executor.');
        $this->admin();
        config()->set('anexos_seguranca.sanitizar_imagens', true);
        $nota = $this->nota();
        $this->post(route('notas.vue.anexos.store', $nota), [
            'tipo' => 'foto',
            'arquivo' => UploadedFile::fake()->image('motor.png', 120, 80),
        ], ['Accept' => 'application/json'])->assertCreated();
        $a = Anexo::firstOrFail();
        $this->assertTrue($a->sanitizado);
        $this->assertSame([120, 80], array_slice(getimagesize(Storage::disk('private')->path($a->arquivo)), 0, 2));
        $this->assertSame(hash_file('sha256', Storage::disk('private')->path($a->arquivo)), $a->sha256_armazenado);
    }

    public function test_upload_com_bytes_vazios_e_rejeitado_sem_criar_anexo(): void
    {
        $this->admin();
        $nota = $this->nota();
        $this->post(route('notas.vue.anexos.store', $nota), [
            'tipo' => 'nf',
            'arquivo' => UploadedFile::fake()->create('vazio.pdf', 1, 'application/pdf'),
        ], ['Accept' => 'application/json'])
            ->assertUnprocessable()->assertJsonValidationErrors('arquivo');
        $this->assertDatabaseCount('anexos', 0);
        $this->assertEmpty(Storage::disk('private')->allFiles('anexos_quarentena'));
    }
}
