<?php

namespace Tests\Feature\Financeiro;

use App\Actions\FinanceiroSocios\CriarContaPagarSocio;
use App\Actions\FinanceiroSocios\CriarContaReceberSocio;
use App\Actions\FinanceiroSocios\ReajustarValorTotalSocio;
use App\Actions\FinanceiroSocios\RegistrarPagamentoSocio;
use App\Actions\FinanceiroSocios\RegistrarRecebimentoSocio;
use App\Models\FormaPagamento;
use App\Models\Socio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class FinanceiroSociosReajusteTotalS01Test extends TestCase
{
    use RefreshDatabase;

    private function pagar(): array
    {
        $socio = Socio::create(['nome' => 'Socio reajuste S01']);
        $conta = app(CriarContaPagarSocio::class)->execute($socio, [
            'descricao'=>'Divida pessoal', 'categoria'=>'Outros',
            'valor'=>'300.00', 'data_emissao'=>'2026-11-01',
            'primeiro_vencimento'=>'2026-11-30', 'quantidade_parcelas'=>3,
        ]);
        return [$socio,$conta];
    }
    private function receber(): array
    {
        $socio=Socio::create(['nome'=>'Socio receber S01']);
        $conta=app(CriarContaReceberSocio::class)->execute($socio,[
            'devedor'=>'Terceiro', 'descricao'=>'Emprestimo', 'origem'=>'pix',
            'valor'=>'300.00', 'data_operacao'=>'2026-11-01',
            'primeiro_vencimento'=>'2026-11-30', 'quantidade_parcelas'=>3,
        ]);
        return [$socio,$conta];
    }
    public function test_pagar_aumenta_total_sem_mudar_pagamentos_e_registra_auditoria(): void
    {
        [, $conta] = $this->pagar();
        $primeira=$conta->parcelas()->firstOrFail();
        $pagamento=app(RegistrarPagamentoSocio::class)->execute($conta,[
            'parcela_id'=>$primeira->id,'valor'=>'70.00',
            'origem'=>'pessoal','data_pagamento'=>'2026-12-01',
        ]);
        $action=app(ReajustarValorTotalSocio::class);
        $this->assertTrue($action->execute($conta,'450.00','Aumento renegociado'));
        $this->assertSame('450.00',$conta->fresh()->valor);
        $this->assertSame(['100.00','100.00','250.00'], $conta->fresh()->parcelas->pluck('valor')->all());
        $this->assertDatabaseHas('pagamentos_contas_pagar_socios',['id'=>$pagamento->id,'valor'=>'70.00']);
        $this->assertSame('parcialmente_paga',$conta->fresh()->status);
        $this->assertDatabaseCount('contas_socios_renegociacoes',1);
        $this->assertFalse($action->execute($conta,'450.00','Mesmo valor'));
        $this->assertDatabaseCount('contas_socios_renegociacoes',1);
    }
    public function test_pagar_impede_reduzir_abaixo_do_pago_e_preserva_conta(): void
    {
        [, $conta]=$this->pagar();
        app(RegistrarPagamentoSocio::class)->execute($conta,[
            'parcela_id'=>$conta->parcelas()->firstOrFail()->id,
            'valor'=>'70.00','origem'=>'pessoal','data_pagamento'=>'2026-12-01'
        ]);
        $this->expectException(InvalidArgumentException::class);
        try { app(ReajustarValorTotalSocio::class)->execute($conta,'69.99','Reducao indevida'); }
        finally {
            $this->assertSame('300.00',$conta->fresh()->valor);
            $this->assertDatabaseCount('contas_socios_renegociacoes',0);
        }
    }
    public function test_pagar_reduz_ate_pago_sem_apagar_parcelas(): void
    {
        [, $conta]=$this->pagar();
        app(RegistrarPagamentoSocio::class)->execute($conta,[
            'parcela_id'=>$conta->parcelas()->firstOrFail()->id,
            'valor'=>'70.00','origem'=>'pessoal','data_pagamento'=>'2026-12-01'
        ]);
        app(ReajustarValorTotalSocio::class)->execute($conta,'70.00','Acordo quitado');
        $this->assertSame('paga',$conta->fresh()->status);
        $this->assertSame(['70.00','0.00','0.00'],$conta->fresh()->parcelas->pluck('valor')->all());
        $this->assertDatabaseCount('parcelas_contas_pagar_socios',3);
    }
    public function test_receber_atualiza_total_e_status_preservando_recebimento(): void
    {
        [, $conta]=$this->receber();
        $forma=FormaPagamento::query()->firstOrCreate(['nome'=>'Pix'],['ativo'=>true]);
        $primeira=$conta->parcelas()->firstOrFail();
        $r=app(RegistrarRecebimentoSocio::class)->execute($conta,[
            'parcela_id'=>$primeira->id,'valor'=>'40.00',
            'forma_pagamento_id'=>$forma->id,'data_recebimento'=>'2026-12-01',
        ]);
        app(ReajustarValorTotalSocio::class)->execute($conta,'40.00','Quitacao negociada');
        $this->assertSame('quitada',$conta->fresh()->status);
        $this->assertSame('40.00',$conta->fresh()->valor);
        $this->assertSame(['40.00','0.00','0.00'],$conta->fresh()->parcelas->pluck('valor')->all());
        $this->assertDatabaseHas('recebimentos_contas_receber_socios',['id'=>$r->id,'valor'=>'40.00']);
        $this->assertDatabaseHas('contas_socios_renegociacoes',['conta_receber_socio_id'=>$conta->id,'valor_liquidado'=>'40.00']);
        app(ReajustarValorTotalSocio::class)->execute($conta,'300.00','Reabertura de divida');
        $this->assertSame('parcial',$conta->fresh()->status);
        $this->assertNull($conta->fresh()->data_quitacao);
    }
    public function test_acesso_exclusivo_admin_e_pertencimento_da_conta(): void
    {
        [$socio,$conta]=$this->pagar();
        $cliente=User::factory()->create(['perfil'=>User::PERFIL_CLIENTE,'status'=>true]);
        $admin=User::factory()->create(['perfil'=>User::PERFIL_ADMIN,'status'=>true]);
        $rota=route('socios-financeiro.contas.valor.update',[$socio,$conta]);
        $dados=['novo_valor_total'=>'290.00','motivo'=>'Desconto autorizado'];
        $this->actingAs($cliente)->patch($rota,$dados)->assertForbidden();
        $this->actingAs($admin)->patch($rota,$dados)->assertRedirect();
        $this->assertSame('290.00',$conta->fresh()->valor);
        $outro=Socio::create(['nome'=>'Socio invalido']);
        $this->actingAs($admin)->patch(route('socios-financeiro.contas.valor.update',[$outro,$conta]),$dados)->assertNotFound();
    }
}
