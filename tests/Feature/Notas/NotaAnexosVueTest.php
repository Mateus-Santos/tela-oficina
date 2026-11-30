<?php

namespace Tests\Feature\Notas;

use App\Models\Anexo;
use App\Models\AnexoVinculo;
use App\Models\Nota;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Support\ArquivoPdfTeste;
use Tests\TestCase;

class NotaAnexosVueTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config()->set('feux_notas.central_vue3', true);
        Storage::fake('private');
    }

    private function admin(): User
    {
        return User::factory()->create(['perfil' => User::PERFIL_ADMIN, 'status' => true]);
    }

    private function nota(string $status = 'Aberto'): Nota
    {
        return Nota::create(['tipo' => 'Venda', 'status' => $status]);
    }

    private function enviar(Nota $nota, string $nome = 'documento.pdf'): array
    {
        $response = $this->actingAs($this->admin())->post(
            route('notas.vue.anexos.store', $nota),
            [
                'tipo' => 'nf',
                'observacoes' => 'Documento original',
                'arquivo' => ArquivoPdfTeste::upload($nome),
            ],
            ['Accept' => 'application/json']
        );

        $response->assertCreated()->assertJsonPath('data.tipo', 'nf');
        return $response->json('data');
    }

    public function test_admin_lista_anexos_privados_sem_expor_caminhos(): void
    {
        $nota = $this->nota();
        $data = $this->enviar($nota);
        $vinculo = AnexoVinculo::findOrFail($data['id']);
        $anexo = $vinculo->anexo;
        Storage::disk('private')->assertExists($anexo->arquivo);

        $response = $this->getJson(route('notas.vue.anexos.index', $nota))
            ->assertOk()
            ->assertJsonPath('pode_gerenciar', true)
            ->assertJsonPath('data.0.id', $vinculo->id)
            ->assertJsonPath('data.0.nome_original', 'documento.pdf');

        $this->assertStringNotContainsString($anexo->arquivo, $response->getContent());
        $this->assertSame(route('anexos.download', $anexo), $response->json('data.0.urls.download'));
        $this->get(route('anexos.preview', $anexo))->assertOk();
        $this->get(route('anexos.download', $anexo))->assertOk();
    }

    public function test_admin_atualiza_metadata_substitui_arquivo_e_exclui_vinculo(): void
    {
        $nota = $this->nota();
        $data = $this->enviar($nota);
        $vinculo = AnexoVinculo::findOrFail($data['id']);
        $antes = $vinculo->anexo->arquivo;

        $this->patchJson(route('notas.vue.anexos.update', [$nota, $vinculo]), [
            'tipo' => 'comprovante',
            'observacoes' => 'Atualizado',
        ])->assertOk()
          ->assertJsonPath('data.tipo', 'comprovante')
          ->assertJsonPath('data.observacoes', 'Atualizado');
        Storage::disk('private')->assertExists($antes);

        $this->patch(route('notas.vue.anexos.update', [$nota, $vinculo]), [
            'tipo' => 'nf',
            'observacoes' => 'Substituído',
            'arquivo' => ArquivoPdfTeste::upload('substituto.pdf'),
        ], ['Accept' => 'application/json'])
            ->assertOk()->assertJsonPath('data.nome_original', 'substituto.pdf');

        $novoAnexo = $vinculo->fresh()->anexo;
        $this->assertNotSame($antes, $novoAnexo->arquivo);
        $this->artisan('anexos:limpar-pendentes')->assertExitCode(0);
        Storage::disk('private')->assertMissing($antes);
        Storage::disk('private')->assertExists($novoAnexo->arquivo);

        $this->deleteJson(route('notas.vue.anexos.destroy', [$nota, $vinculo]))
            ->assertOk()->assertJsonPath('id', $vinculo->id);
        $this->assertDatabaseMissing('anexos_vinculos', ['id' => $vinculo->id]);
        $this->assertDatabaseMissing('anexos', ['id' => $novoAnexo->id]);
        $this->artisan('anexos:limpar-pendentes')->assertExitCode(0);
        Storage::disk('private')->assertMissing($novoAnexo->arquivo);
    }

    public function test_nao_permitem_mutar_vinculo_de_outra_nota(): void
    {
        $notaA = $this->nota();
        $notaB = $this->nota();
        $data = $this->enviar($notaA);
        $vinculo = AnexoVinculo::findOrFail($data['id']);

        $this->getJson(route('notas.vue.anexos.index', $notaB))
            ->assertOk()->assertJsonCount(0, 'data');
        $this->patchJson(route('notas.vue.anexos.update', [$notaB, $vinculo]), [
            'tipo' => 'outro',
        ])->assertNotFound();
        $this->deleteJson(route('notas.vue.anexos.destroy', [$notaB, $vinculo]))
            ->assertNotFound();
        $this->assertDatabaseHas('anexos_vinculos', ['id' => $vinculo->id, 'tipo' => 'nf']);
        Storage::disk('private')->assertExists($vinculo->anexo->arquivo);
    }

    public function test_nota_encerrada_pode_ser_consultada_mas_nao_alterada(): void
    {
        $nota = $this->nota();
        $data = $this->enviar($nota);
        $vinculo = AnexoVinculo::findOrFail($data['id']);
        $nota->update(['status' => 'Cancelado']);

        $this->getJson(route('notas.vue.anexos.index', $nota))
            ->assertOk()->assertJsonPath('pode_gerenciar', false)->assertJsonCount(1, 'data');
        $this->post(route('notas.vue.anexos.store', $nota), [
            'tipo' => 'nf', 'arquivo' => ArquivoPdfTeste::upload('outro.pdf'),
        ], ['Accept' => 'application/json'])->assertStatus(409);
        $this->patchJson(route('notas.vue.anexos.update', [$nota, $vinculo]), [
            'tipo' => 'outro',
        ])->assertStatus(409);
        $this->deleteJson(route('notas.vue.anexos.destroy', [$nota, $vinculo]))
            ->assertStatus(409);
        $this->assertDatabaseHas('anexos_vinculos', ['id' => $vinculo->id, 'tipo' => 'nf']);
    }

    public function test_cliente_bloqueado_e_visitante_nao_acessam_contrato(): void
    {
        $nota = $this->nota();
        $this->getJson(route('notas.vue.anexos.index', $nota))->assertUnauthorized();

        $cliente = User::factory()->create(['perfil' => User::PERFIL_CLIENTE, 'status' => true]);
        $this->actingAs($cliente)
            ->getJson(route('notas.vue.anexos.index', $nota))->assertForbidden();
        $this->postJson(route('notas.vue.anexos.store', $nota), [])->assertForbidden();
    }

    public function test_request_rejeita_formato_tipo_e_tamanho_invalidos(): void
    {
        $nota = $this->nota();
        $this->actingAs($this->admin());
        $this->post(route('notas.vue.anexos.store', $nota), [
            'tipo' => 'tipo_invalido',
            'arquivo' => UploadedFile::fake()->create('executavel.exe', 10, 'application/octet-stream'),
        ], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors(['tipo', 'arquivo']);

        $this->post(route('notas.vue.anexos.store', $nota), [
            'tipo' => 'nf',
            'arquivo' => UploadedFile::fake()->create('grande.pdf', 2050, 'application/pdf'),
        ], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors('arquivo');
        $this->assertSame(0, Anexo::count());
    }

    public function test_substituicao_em_anexo_compartilhado_preserva_arquivo_de_outra_nota(): void
    {
        $notaA = $this->nota();
        $notaB = $this->nota();
        $data = $this->enviar($notaA);
        $vinculoA = AnexoVinculo::findOrFail($data['id']);
        $anexoOriginal = $vinculoA->anexo;
        $caminhoOriginal = $anexoOriginal->arquivo;

        $vinculoB = AnexoVinculo::create([
            'anexo_id' => $anexoOriginal->id,
            'vinculavel_type' => Nota::class,
            'vinculavel_id' => $notaB->id,
            'tipo' => 'nf',
            'observacoes' => 'Historico da segunda Nota',
        ]);

        $this->patch(route('notas.vue.anexos.update', [$notaA, $vinculoA]), [
            'tipo' => 'comprovante',
            'arquivo' => ArquivoPdfTeste::upload('novo.pdf'),
        ], ['Accept' => 'application/json'])->assertOk();

        $vinculoA->refresh();
        $this->assertNotSame($anexoOriginal->id, $vinculoA->anexo_id);
        $this->assertSame($anexoOriginal->id, $vinculoB->fresh()->anexo_id);
        Storage::disk('private')->assertExists($caminhoOriginal);
        Storage::disk('private')->assertExists($vinculoA->anexo->arquivo);

        $this->deleteJson(route('notas.vue.anexos.destroy', [$notaA, $vinculoA]))
            ->assertOk();
        Storage::disk('private')->assertExists($caminhoOriginal);
        $this->assertDatabaseHas('anexos_vinculos', ['id' => $vinculoB->id]);
    }

    public function test_feature_gate_desligado_nao_expoe_endpoint(): void
    {
        config()->set('feux_notas.central_vue3', false);
        $nota = $this->nota();
        $this->actingAs($this->admin())
            ->getJson(route('notas.vue.anexos.index', $nota))->assertNotFound();
    }

    public function test_upload_legado_continua_redirecionando(): void
    {
        $nota = $this->nota();
        $this->actingAs($this->admin())
            ->post(route('notas.anexos.store', $nota), [
                'tipo' => 'nf',
                'arquivo' => ArquivoPdfTeste::upload('legado.pdf'),
            ])->assertRedirect(route('notas.show', $nota));
    }
}
