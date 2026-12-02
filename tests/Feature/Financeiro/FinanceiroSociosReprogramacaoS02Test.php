<?php

namespace Tests\Feature\Financeiro;

use App\Actions\FinanceiroSocios\CriarContaPagarSocio;
use App\Actions\FinanceiroSocios\CriarContaReceberSocio;
use App\Actions\FinanceiroSocios\ReajustarValorTotalSocio;
use App\Actions\FinanceiroSocios\RegistrarPagamentoSocio;
use App\Actions\FinanceiroSocios\RegistrarRecebimentoSocio;
use App\Actions\FinanceiroSocios\ReprogramarParcelasSocio;
use App\Models\FormaPagamento;
use App\Models\ParcelaContaPagarSocio;
use App\Models\ParcelaContaReceberSocio;
use App\Models\Socio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Tests\TestCase;

class FinanceiroSociosReprogramacaoS02Test extends TestCase
{
    use RefreshDatabase;

    private function pagar(): array
    {
        $socio = Socio::create(['nome' => 'Sócio S02 pagar']);
        $conta = app(CriarContaPagarSocio::class)->execute($socio, [
            'descricao' => 'Conta S02', 'categoria' => 'Outros',
            'valor' => '300.00', 'data_emissao' => '2026-11-01',
            'primeiro_vencimento' => '2026-11-30', 'quantidade_parcelas' => 3,
        ]);
        return [$socio, $conta];
    }

    private function receber(): array
    {
        $socio = Socio::create(['nome' => 'Sócio S02 receber']);
        $conta = app(CriarContaReceberSocio::class)->execute($socio, [
            'devedor' => 'Terceiro S02', 'descricao' => 'Empréstimo S02', 'origem' => 'pix',
            'valor' => '300.00', 'data_operacao' => '2026-11-01',
            'primeiro_vencimento' => '2026-11-30', 'quantidade_parcelas' => 3,
        ]);
        return [$socio, $conta];
    }

    private function linhas($conta): array
    {
        return $conta->parcelas()->get()->map(fn ($p) => [
            'id' => $p->id, 'valor' => (string) $p->valor,
            'data_vencimento' => $p->data_vencimento->format('Y-m-d'),
        ])->all();
    }

    public function test_pagar_pode_adicionar_parcela_e_reprogramar_sem_alterar_total(): void
    {
        [, $conta] = $this->pagar();
        $linhas = $this->linhas($conta);
        $linhas[2]['valor'] = '50.00';
        $resultado = app(ReprogramarParcelasSocio::class)->execute($conta, [
            'parcelas' => $linhas,
            'novas_parcelas' => [['valor' => '50.00', 'data_vencimento' => '2027-03-10']],
            'motivo' => 'Divisão acordada',
        ]);
        $this->assertSame(1, $resultado['incluidas']);
        $this->assertSame('300.00', $conta->fresh()->valor);
        $this->assertSame(['100.00', '100.00', '50.00', '50.00'],
            $conta->fresh()->parcelas->pluck('valor')->all());
        $this->assertDatabaseCount('parcelas_socios_reprogramacoes', 1);
        $this->assertSame(0, app(ReprogramarParcelasSocio::class)->execute($conta, [
            'parcelas' => $this->linhas($conta), 'motivo' => 'Sem alterações',
        ])['alteradas']);
        $this->assertDatabaseCount('parcelas_socios_reprogramacoes', 1);
    }

    public function test_pagar_arquiva_sem_delete_e_preserva_historico_de_ajuste(): void
    {
        [, $conta] = $this->pagar();
        $linhas = $this->linhas($conta);
        $idArquivado = $linhas[2]['id'];
        // A FK historica em ajustes usa cascade, portanto S02 NUNCA deleta a linha.
        DB::table('parcelas_contas_pagar_socios_ajustes')->insert([
            'conta_pagar_socio_id' => $conta->id, 'parcela_conta_pagar_socio_id' => $idArquivado,
            'valor_anterior' => '95.00', 'valor_novo' => '100.00',
            'vencimento_anterior' => '2027-01-29', 'vencimento_novo' => '2027-01-30',
            'motivo' => 'Correção anterior', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $linhas[0]['valor'] = '200.00';
        $linhas[2]['remover'] = '1';
        $resultado = app(ReprogramarParcelasSocio::class)->execute($conta, [
            'parcelas' => $linhas, 'motivo' => 'Consolidação de parcela',
        ]);
        $this->assertSame(1, $resultado['arquivadas']);
        $this->assertCount(2, $conta->fresh()->parcelas);
        $this->assertNotNull(ParcelaContaPagarSocio::findOrFail($idArquivado)->arquivada_em);
        $this->assertDatabaseCount('parcelas_contas_pagar_socios_ajustes', 1);
        $this->assertDatabaseCount('parcelas_contas_pagar_socios', 3);
        $this->assertSame('300.00', $conta->fresh()->valor);
    }

    public function test_pagar_com_pagamento_nao_arquiva_nem_reduz_abaixo_do_pago(): void
    {
        [, $conta] = $this->pagar();
        $primeira = $conta->parcelas()->firstOrFail();
        $pagamento = app(RegistrarPagamentoSocio::class)->execute($conta, [
            'parcela_id' => $primeira->id, 'valor' => '70.00',
            'origem' => 'pessoal', 'data_pagamento' => '2026-12-01',
        ]);
        $linhas = $this->linhas($conta);
        $linhas[0]['remover'] = '1';
        try {
            app(ReprogramarParcelasSocio::class)->execute($conta, [
                'parcelas' => $linhas, 'motivo' => 'Arquivamento indevido',
            ]);
            $this->fail('Deveria bloquear arquivamento com pagamento.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('histórico', $e->getMessage());
        }
        $linhas = $this->linhas($conta);
        $linhas[0]['valor'] = '69.99';
        $linhas[2]['valor'] = '130.01';
        $this->expectException(InvalidArgumentException::class);
        try {
            app(ReprogramarParcelasSocio::class)->execute($conta, [
                'parcelas' => $linhas, 'motivo' => 'Valor abaixo do pago',
            ]);
        } finally {
            $this->assertSame('100.00', $primeira->fresh()->valor);
            $this->assertDatabaseHas('pagamentos_contas_pagar_socios', ['id' => $pagamento->id, 'valor' => '70.00']);
            $this->assertDatabaseCount('parcelas_socios_reprogramacoes', 0);
        }
    }

    public function test_pagar_bloqueia_pagamento_em_parcela_arquivada(): void
    {
        [, $conta] = $this->pagar();
        $linhas = $this->linhas($conta);
        $id = $linhas[2]['id'];
        $linhas[0]['valor'] = '200.00';
        $linhas[2]['remover'] = '1';
        app(ReprogramarParcelasSocio::class)->execute($conta, [
            'parcelas' => $linhas, 'motivo' => 'Arquivar parcela sem histórico',
        ]);
        $this->assertNotNull(ParcelaContaPagarSocio::findOrFail($id)->arquivada_em);
        $this->expectException(InvalidArgumentException::class);
        app(RegistrarPagamentoSocio::class)->execute($conta, [
            'parcela_id' => $id, 'valor' => '1.00',
            'origem' => 'pessoal', 'data_pagamento' => '2026-12-01',
        ]);
    }

    public function test_pagar_rejeita_historico_estornado_para_arquivar(): void
    {
        [, $conta] = $this->pagar();
        $primeira = $conta->parcelas()->firstOrFail();
        $pagamento = app(RegistrarPagamentoSocio::class)->execute($conta, [
            'parcela_id' => $primeira->id, 'valor' => '30.00',
            'origem' => 'pessoal', 'data_pagamento' => '2026-12-01',
        ]);
        $pagamento->update(['estornado_em' => now(), 'motivo_estorno' => 'Teste']);
        $linhas = $this->linhas($conta);
        $linhas[0]['remover'] = '1';
        $this->expectException(InvalidArgumentException::class);
        app(ReprogramarParcelasSocio::class)->execute($conta, [
            'parcelas' => $linhas, 'motivo' => 'Histórico estornado ainda conta',
        ]);
    }

    public function test_pagar_rejeita_soma_incorreta_sem_escrita(): void
    {
        [, $conta] = $this->pagar();
        $linhas = $this->linhas($conta);
        $linhas[1]['valor'] = '90.00';
        $this->expectException(InvalidArgumentException::class);
        try {
            app(ReprogramarParcelasSocio::class)->execute($conta, [
                'parcelas' => $linhas, 'motivo' => 'Tentativa incompleta',
            ]);
        } finally {
            $this->assertSame(['100.00', '100.00', '100.00'], $conta->fresh()->parcelas->pluck('valor')->all());
            $this->assertDatabaseCount('parcelas_socios_reprogramacoes', 0);
        }
    }

    public function test_pagar_rejeita_parcela_estranha_mesmo_com_soma_correta(): void
    {
        [, $conta] = $this->pagar();
        [, $outro] = $this->pagar();
        $linhas = $this->linhas($conta);
        $linhas[0]['id'] = $outro->parcelas()->firstOrFail()->id;
        $this->expectException(InvalidArgumentException::class);
        app(ReprogramarParcelasSocio::class)->execute($conta, [
            'parcelas' => $linhas, 'motivo' => 'Parcela não pertence',
        ]);
    }

    public function test_receber_reorganiza_sem_alterar_recebimento_nem_valor_total(): void
    {
        [, $conta] = $this->receber();
        $forma = FormaPagamento::query()->firstOrCreate(['nome' => 'Pix S02'], ['ativo' => true]);
        $primeira = $conta->parcelas()->firstOrFail();
        $movimento = app(RegistrarRecebimentoSocio::class)->execute($conta, [
            'parcela_id' => $primeira->id, 'valor' => '40.00',
            'forma_pagamento_id' => $forma->id, 'data_recebimento' => '2026-12-01',
        ]);
        $linhas = $this->linhas($conta);
        $linhas[0]['valor'] = '70.00';
        $linhas[2]['valor'] = '80.00';
        $linhas[2]['data_vencimento'] = '2027-02-20';
        $resultado = app(ReprogramarParcelasSocio::class)->execute($conta, [
            'parcelas' => $linhas,
            'novas_parcelas' => [['valor' => '50.00', 'data_vencimento' => '2027-03-20']],
            'motivo' => 'Novo calendário do empréstimo',
        ]);
        $this->assertSame(1, $resultado['incluidas']);
        $this->assertSame('300.00', $conta->fresh()->valor);
        $this->assertDatabaseHas('recebimentos_contas_receber_socios', ['id' => $movimento->id, 'valor' => '40.00']);
        $this->assertSame('parcial', $conta->fresh()->status);
        $this->assertCount(4, $conta->fresh()->parcelas);
        $this->assertDatabaseCount('parcelas_socios_reprogramacoes', 1);
    }

    public function test_receber_arquiva_sem_pagamento_e_bloqueia_receber_na_linha_arquivada(): void
    {
        [, $conta] = $this->receber();
        $linhas = $this->linhas($conta);
        $antigoId = $linhas[2]['id'];
        $linhas[0]['valor'] = '200.00';
        $linhas[2]['remover'] = '1';
        app(ReprogramarParcelasSocio::class)->execute($conta, [
            'parcelas' => $linhas, 'motivo' => 'Eliminar parcela sem movimento',
        ]);
        $this->assertCount(2, $conta->fresh()->parcelas);
        $this->assertNotNull(ParcelaContaReceberSocio::findOrFail($antigoId)->arquivada_em);
        $forma = FormaPagamento::query()->firstOrCreate(['nome' => 'Pix S02'], ['ativo' => true]);
        $this->expectException(InvalidArgumentException::class);
        app(RegistrarRecebimentoSocio::class)->execute($conta, [
            'parcela_id' => $antigoId, 'valor' => '1.00',
            'forma_pagamento_id' => $forma->id, 'data_recebimento' => '2026-12-01',
        ]);
    }

    public function test_s01_reajuste_funciona_depois_do_arquivamento_s02(): void
    {
        [, $conta] = $this->pagar();
        $linhas = $this->linhas($conta);
        $linhas[0]['valor'] = '200.00';
        $linhas[2]['remover'] = '1';
        app(ReprogramarParcelasSocio::class)->execute($conta, [
            'parcelas' => $linhas, 'motivo' => 'Arquivamento para renegociação',
        ]);
        $this->assertTrue(app(ReajustarValorTotalSocio::class)->execute($conta, '400.00', 'Aumento após reprogramação'));
        $this->assertSame('400.00', $conta->fresh()->valor);
        $this->assertCount(2, $conta->fresh()->parcelas);
        $this->assertSame(['200.00', '200.00'], $conta->fresh()->parcelas->pluck('valor')->all());
    }

    public function test_s02_controllers_so_admin_e_socio_correto(): void
    {
        [$socio, $conta] = $this->pagar();
        [$socioReceber, $receber] = $this->receber();
        $cliente = User::factory()->create(['perfil' => User::PERFIL_CLIENTE, 'status' => true]);
        $admin = User::factory()->create(['perfil' => User::PERFIL_ADMIN, 'status' => true]);
        $dadosPagar = ['parcelas' => $this->linhas($conta), 'motivo' => 'Agenda conferida'];
        $dadosReceber = ['parcelas' => $this->linhas($receber), 'motivo' => 'Agenda conferida'];
        $rotaPagar = route('socios-financeiro.contas.reprogramar', [$socio, $conta]);
        $rotaReceber = route('socios-financeiro.receber.reprogramar', [$socioReceber, $receber]);
        $this->actingAs($cliente)->patch($rotaPagar, $dadosPagar)->assertForbidden();
        $this->actingAs($cliente)->patch($rotaReceber, $dadosReceber)->assertForbidden();
        $this->actingAs($admin)->patch($rotaPagar, $dadosPagar)->assertRedirect();
        $this->actingAs($admin)->patch($rotaReceber, $dadosReceber)->assertRedirect();
        $outro = Socio::create(['nome' => 'Outro sócio S02']);
        $this->actingAs($admin)->patch(route('socios-financeiro.contas.reprogramar', [$outro, $conta]), $dadosPagar)->assertNotFound();
        $this->actingAs($admin)->patch(route('socios-financeiro.receber.reprogramar', [$outro, $receber]), $dadosReceber)->assertNotFound();
    }
}
