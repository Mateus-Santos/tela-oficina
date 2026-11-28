<?php

namespace Tests\Feature\Compras;

use App\Actions\Compra\CancelarCompra;
use App\Actions\Compra\EstornarCompra;
use App\Actions\Compra\RegistrarDevolucaoCompra;
use App\Actions\Compra\RegistrarDevolucaoDocumentalCompra;
use App\Actions\Compra\RegistrarEntradaCompra;
use App\Models\Compra;
use App\Models\CompraItem;
use App\Models\ContaPagar;
use App\Models\Produto;
use App\Services\Compra\ValorDevidoCompra;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Tests\TestCase;

class CancelamentoComDevolucaoTest extends TestCase
{
    use RefreshDatabase;

    private function preparar(int $qtd = 5, int $aceita = 5, bool $lancar = true): array
    {
        $fornecedorId = DB::table('fornecedores')->insertGetId([
            'nome' => 'Fornecedor Cancelamento D01/D04', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $produtoId = DB::table('produtos')->insertGetId([
            'nome' => 'Produto Cancelamento', 'descricao' => 'Teste compensacao de devolucao',
            'quantidade' => '10.000', 'estoque_minimo' => '1.000',
            'preco_uni' => '100.00', 'codigo_fabricante' => 'CANCEL-'.Str::random(12),
            'status' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $compra = Compra::create([
            'fornecedor_id' => $fornecedorId,
            'numero_nf' => 'CANCEL-'.Str::random(12),
            'data_entrada' => today()->toDateString(),
            'valor_produtos' => $qtd * 100, 'valor_total' => $qtd * 100,
            'status' => Compra::STATUS_APROVADA,
        ]);
        $item = CompraItem::create([
            'compra_id' => $compra->id,
            'produto_id' => $produtoId, 'descricao' => 'Produto cancelamento',
            'quantidade' => $qtd, 'quantidade_conferida' => $aceita,
            'quantidade_aceita' => $aceita, 'valor_unitario' => 100,
            'desconto' => 0, 'valor_total' => $qtd * 100,
        ]);
        $produto = Produto::findOrFail($produtoId);
        if ($lancar) {
            app(RegistrarEntradaCompra::class)->execute($compra);
        }
        return [$compra, $item, $produto];
    }

    private function operacional(Compra $compra, CompraItem $item, string $qtd = '2.000')
    {
        return app(RegistrarDevolucaoCompra::class)->execute($compra, [
            'operacao_uuid' => (string) Str::uuid(),
            'referencia_documento' => 'DEV-OP-'.Str::random(8),
            'chave_nfe' => null, 'data_documento' => today()->toDateString(),
            'motivo' => 'Devolucao operacional no teste de cancelamento.',
            'confirmacao_fisica' => '1', 'itens' => [$item->id => $qtd],
        ], null);
    }

    private function documental(Compra $compra, CompraItem $item, string $qtd, string $tipo)
    {
        return app(RegistrarDevolucaoDocumentalCompra::class)->execute($compra, [
            'operacao_uuid' => (string) Str::uuid(),
            'referencia_documento' => 'DEV-DOC-'.Str::random(8),
            'chave_nfe' => null, 'data_documento' => today()->toDateString(),
            'motivo' => 'Devolucao documentada no teste de cancelamento.',
            'confirmacao_fisica' => '1', 'confirmacao_financeira' => '1',
            'itens' => [$item->id => ['quantidade' => $qtd, 'modalidade' => $tipo]],
        ], null);
    }

    public function test_estorno_com_duas_devolucoes_operacionais_gera_compensacoes_e_preserva_historico(): void
    {
        [$compra, $item, $produto] = $this->preparar();
        $a = $this->operacional($compra, $item, '2.000');
        $b = $this->operacional($compra, $item, '1.000');
        $this->assertSame('12.000', $produto->fresh()->quantidade);

        app(EstornarCompra::class)->execute($compra);

        $this->assertSame(Compra::STATUS_CANCELADA, $compra->fresh()->status);
        $this->assertSame('10.000', $produto->fresh()->quantidade);
        $this->assertSame('cancelada', $a->fresh()->status);
        $this->assertSame('cancelada', $b->fresh()->status);
        $this->assertDatabaseCount('compra_devolucoes', 2);
        $this->assertDatabaseCount('compra_devolucao_itens', 2);
        $this->assertDatabaseCount('movimentacao_estoques', 6);
        $this->assertSame(2, DB::table('movimentacao_estoques')
            ->where('observacoes', 'like', 'Compensacao de devolucao%')->count());
        $this->assertSame(1, DB::table('movimentacao_estoques')
            ->where('observacoes', 'like', 'Estorno da entrada da Compra%')->count());
    }

    public function test_documental_estoque_abate_antes_e_encerra_sem_deixar_abatimento_ativo(): void
    {
        [$compra, $item, $produto] = $this->preparar();
        $devolucao = $this->documental($compra, $item, '2.000', 'estoque');
        $this->assertSame('aplicada', $devolucao->situacao_financeira);
        $this->assertSame(30000, app(ValorDevidoCompra::class)->valorLiquidoCentavos($compra));

        app(EstornarCompra::class)->execute($compra);

        $this->assertSame('10.000', $produto->fresh()->quantidade);
        $this->assertSame('cancelada', $devolucao->fresh()->status);
        $this->assertSame('aplicada', $devolucao->fresh()->situacao_financeira);
        $this->assertSame(50000, app(ValorDevidoCompra::class)->valorLiquidoCentavos($compra));
        $this->assertDatabaseCount('movimentacao_estoques', 4);
    }

    public function test_recusa_documental_nao_gera_entrada_ficticia_no_estorno(): void
    {
        [$compra, $item, $produto] = $this->preparar(5, 3);
        $devolucao = $this->documental($compra, $item, '2.000', 'recusado');
        $this->assertNull($devolucao->itens->first()->movimentacao_estoque_id);

        app(EstornarCompra::class)->execute($compra);

        $this->assertSame('10.000', $produto->fresh()->quantidade);
        $this->assertSame('cancelada', $devolucao->fresh()->status);
        $this->assertDatabaseCount('movimentacao_estoques', 2);
        $this->assertSame(0, DB::table('movimentacao_estoques')
            ->where('observacoes', 'like', 'Compensacao de devolucao%')->count());
    }

    public function test_cancelar_compra_sem_entrada_desativa_recusa_documental(): void
    {
        [$compra, $item, $produto] = $this->preparar(2, 0, false);
        $devolucao = $this->documental($compra, $item, '2.000', 'recusado');

        app(CancelarCompra::class)->execute($compra);

        $this->assertSame(Compra::STATUS_CANCELADA, $compra->fresh()->status);
        $this->assertSame('cancelada', $devolucao->fresh()->status);
        $this->assertSame('10.000', $produto->fresh()->quantidade);
        $this->assertDatabaseCount('movimentacao_estoques', 0);
    }

    public function test_estoque_insuficiente_faz_rollback_das_compensacoes_e_do_cancelamento(): void
    {
        [$compra, $item, $produto] = $this->preparar();
        $devolucao = $this->operacional($compra, $item, '2.000');
        $produto->update(['quantidade' => '1.000']);
        try {
            app(EstornarCompra::class)->execute($compra);
            $this->fail('Estorno com saldo insuficiente deveria falhar.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('Estoque insuficiente', $e->getMessage());
        }

        $this->assertSame('1.000', $produto->fresh()->quantidade);
        $this->assertSame(Compra::STATUS_APROVADA, $compra->fresh()->status);
        $this->assertSame('efetivada', $devolucao->fresh()->status);
        $this->assertDatabaseCount('movimentacao_estoques', 2);
    }

    public function test_movimento_de_devolucao_inconsistente_bloqueia_sem_alterar_nada(): void
    {
        [$compra, $item, $produto] = $this->preparar();
        $devolucao = $this->operacional($compra, $item);
        $devolucao->itens()->firstOrFail()->update(['movimentacao_estoque_id' => null]);

        $this->expectException(InvalidArgumentException::class);
        try {
            app(EstornarCompra::class)->execute($compra);
        } finally {
            $this->assertSame('13.000', $produto->fresh()->quantidade);
            $this->assertSame(Compra::STATUS_APROVADA, $compra->fresh()->status);
            $this->assertSame('efetivada', $devolucao->fresh()->status);
            $this->assertDatabaseCount('movimentacao_estoques', 2);
        }
    }

    public function test_conta_ativa_continua_bloqueando_cancelamento_e_preservando_devolucao(): void
    {
        [$compra, $item, $produto] = $this->preparar();
        $devolucao = $this->documental($compra, $item, '1.000', 'estoque');
        $conta = ContaPagar::create([
            'fornecedor_id' => $compra->fornecedor_id,
            'compra_id' => $compra->id,
            'descricao' => 'Conta ativa de homologacao',
            'valor' => '400.00', 'data_emissao' => today()->toDateString(),
            'data_vencimento' => today()->addMonth()->toDateString(),
            'status' => 'aberta',
        ]);
        $this->expectException(InvalidArgumentException::class);
        try {
            app(EstornarCompra::class)->execute($compra);
        } finally {
            $this->assertSame('14.000', $produto->fresh()->quantidade);
            $this->assertSame('efetivada', $devolucao->fresh()->status);
            $this->assertSame('aberta', $conta->fresh()->status);
            $this->assertSame(Compra::STATUS_APROVADA, $compra->fresh()->status);
            $this->assertDatabaseCount('movimentacao_estoques', 2);
        }
    }

    public function test_d04_com_conta_historica_cancelada_bloqueia_sem_alterar_estoque_ou_documentos(): void
    {
        [$compra, $item, $produto] = $this->preparar();
        $devolucao = $this->documental($compra, $item, '1.000', 'estoque');
        $this->assertSame('aplicada', $devolucao->situacao_financeira);
        // Simula conta que foi ajustada pela D04 e depois cancelada.
        // O historico nao pode ser apagado silenciosamente.
        $conta = ContaPagar::create([
            'fornecedor_id' => $compra->fornecedor_id,
            'compra_id' => $compra->id,
            'descricao' => 'Conta historica cancelada apos D04',
            'valor' => '400.00',
            'data_emissao' => today()->toDateString(),
            'data_vencimento' => today()->addMonth()->toDateString(),
            'status' => 'cancelada',
        ]);
        try {
            app(EstornarCompra::class)->execute($compra);
            $this->fail('D04 com vinculo financeiro historico deveria bloquear.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('financeiro historico', $e->getMessage());
        }
        $this->assertSame(Compra::STATUS_APROVADA, $compra->fresh()->status);
        $this->assertSame('efetivada', $devolucao->fresh()->status);
        $this->assertSame('cancelada', $conta->fresh()->status);
        $this->assertSame('14.000', $produto->fresh()->quantidade);
        $this->assertDatabaseCount('movimentacao_estoques', 2);
    }

    public function test_cancelamento_documental_nao_deixa_conciliacao_pendente_ativa(): void
    {
        [$compra, $item] = $this->preparar(2, 0, false);
        $devolucao = $this->documental($compra, $item, '2.000', 'recusado');
        $this->assertFalse(app(ValorDevidoCompra::class)->precisaConciliacao($compra));
        app(CancelarCompra::class)->execute($compra);
        $this->assertSame('cancelada', $devolucao->fresh()->status);
        $this->assertFalse(app(ValorDevidoCompra::class)->precisaConciliacao($compra));
    }

    public function test_duplo_cancelamento_nao_duplica_movimentos(): void
    {
        [$compra, $item, $produto] = $this->preparar();
        $devolucao = $this->operacional($compra, $item);
        app(EstornarCompra::class)->execute($compra);
        $this->expectException(InvalidArgumentException::class);
        try {
            app(EstornarCompra::class)->execute($compra);
        } finally {
            $this->assertSame('10.000', $produto->fresh()->quantidade);
            $this->assertSame('cancelada', $devolucao->fresh()->status);
            $this->assertDatabaseCount('movimentacao_estoques', 4);
        }
    }
}
