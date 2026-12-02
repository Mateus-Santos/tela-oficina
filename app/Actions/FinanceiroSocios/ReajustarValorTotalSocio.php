<?php

namespace App\Actions\FinanceiroSocios;

use App\Models\ContaPagarSocio;
use App\Models\ContaReceberSocio;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * S01: reajuste de valor total sem alterar, excluir ou desvincular pagamentos.
 * S02 cuidara da inclusao/exclusao de parcelas e seus vencimentos.
 */
final class ReajustarValorTotalSocio
{
    public function execute(
        ContaPagarSocio|ContaReceberSocio $conta,
        string $novoValor,
        string $motivo,
        ?int $usuarioId = null
    ): bool {
        $motivo = trim($motivo);
        if (mb_strlen($motivo) < 5 || mb_strlen($motivo) > 500) {
            throw new InvalidArgumentException('Informe uma justificativa de 5 a 500 caracteres.');
        }
        $novoTotal = DinheiroSocios::centavos($novoValor);
        if ($novoTotal <= 0) {
            throw new InvalidArgumentException('O valor total da dívida deve ser maior que zero.');
        }

        return DB::transaction(function () use ($conta, $novoTotal, $motivo, $usuarioId): bool {
            $pagar = $conta instanceof ContaPagarSocio;
            $conta = $pagar
                ? ContaPagarSocio::query()->lockForUpdate()->findOrFail($conta->id)
                : ContaReceberSocio::query()->lockForUpdate()->findOrFail($conta->id);

            if ($conta->status === 'cancelada') {
                throw new InvalidArgumentException('Conta cancelada não pode ter valor alterado.');
            }
            $valorAntigo = DinheiroSocios::centavos((string) $conta->valor);
            if ($valorAntigo === $novoTotal) {
                return false; // idempotente; nenhuma auditoria artificial
            }

            $parcelas = $conta->parcelas()->orderBy('numero')->orderBy('id')
                ->lockForUpdate()->get();
            if ($parcelas->isEmpty()) {
                throw new InvalidArgumentException('Conta sem parcelas. Corrija a integridade antes de reajustar.');
            }

            $totalParcelas = 0;
            $totalLiquidado = 0;
            $snapshot = [];
            foreach ($parcelas as $parcela) {
                $anterior = DinheiroSocios::centavos((string) $parcela->valor);
                // Bloqueia linhas financeiras antes de ajustar parcelas, como nas Actions de pagamento.
                $movimentos = $pagar
                    ? $parcela->pagamentosAtivos()->lockForUpdate()->get()
                    : $parcela->recebimentosAtivos()->lockForUpdate()->get();
                $liquidado = 0;
                foreach ($movimentos as $movimento) {
                    $liquidado += DinheiroSocios::centavos((string) $movimento->valor);
                }
                if ($anterior < 0 || $anterior < $liquidado) {
                    throw new InvalidArgumentException('Parcela inconsistente com pagamentos ativos; reajuste bloqueado.');
                }
                $totalParcelas += $anterior;
                $totalLiquidado += $liquidado;
                $snapshot[] = [
                    'id' => (int) $parcela->id,
                    'numero' => (int) $parcela->numero,
                    'valor_anterior' => DinheiroSocios::decimal($anterior),
                    'valor_novo' => DinheiroSocios::decimal($anterior),
                    'liquidado' => DinheiroSocios::decimal($liquidado),
                    '_obj' => $parcela, '_atual' => $anterior, '_liquidado' => $liquidado,
                ];
            }
            if ($totalParcelas !== $valorAntigo) {
                throw new InvalidArgumentException('Soma das parcelas diferente do valor da conta; reajuste bloqueado.');
            }
            if ($novoTotal < $totalLiquidado) {
                throw new InvalidArgumentException(sprintf(
                    'Valor solicitado de R$ %s é inferior aos R$ %s já liquidados.',
                    number_format($novoTotal / 100, 2, ',', '.'),
                    number_format($totalLiquidado / 100, 2, ',', '.')
                ));
            }

            $diferenca = $novoTotal - $valorAntigo;
            if ($diferenca > 0) {
                // Aumentos vao para a ultima parcela, sem tocar em pagamentos antigos.
                $i = count($snapshot) - 1;
                $snapshot[$i]['_atual'] += $diferenca;
            } else {
                // Reduz somente o saldo NAO liquidado, das parcelas finais para as primeiras.
                $reduzir = -$diferenca;
                for ($i = count($snapshot) - 1; $i >= 0 && $reduzir > 0; $i--) {
                    $livre = $snapshot[$i]['_atual'] - $snapshot[$i]['_liquidado'];
                    $abatimento = min($reduzir, $livre);
                    $snapshot[$i]['_atual'] -= $abatimento;
                    $reduzir -= $abatimento;
                }
                if ($reduzir !== 0) {
                    throw new InvalidArgumentException('Não foi possível distribuir a redução sem afetar valores já liquidados.');
                }
            }

            $conferencia = 0;
            $historico = [];
            foreach ($snapshot as $linha) {
                $valor = $linha['_atual'];
                if ($valor < $linha['_liquidado'] || $valor < 0) {
                    throw new InvalidArgumentException('A nova parcela não pode ser inferior ao que já foi pago.');
                }
                $conferencia += $valor;
                if ($linha['valor_anterior'] !== DinheiroSocios::decimal($valor)) {
                    $linha['_obj']->update(['valor' => DinheiroSocios::decimal($valor)]);
                }
                $historico[] = [
                    'parcela_id' => $linha['id'], 'numero' => $linha['numero'],
                    'anterior' => $linha['valor_anterior'],
                    'novo' => DinheiroSocios::decimal($valor),
                    'liquidado' => $linha['liquidado'],
                ];
            }
            if ($conferencia !== $novoTotal) {
                throw new InvalidArgumentException('Falha na conferência das parcelas. Operação revertida.');
            }

            $status = $totalLiquidado >= $novoTotal
                ? ($pagar ? 'paga' : 'quitada')
                : ($totalLiquidado > 0 ? ($pagar ? 'parcialmente_paga' : 'parcial') : 'aberta');
            $atualizacao = ['valor' => DinheiroSocios::decimal($novoTotal), 'status' => $status];
            if (! $pagar) {
                $atualizacao['data_quitacao'] = $status === 'quitada'
                    ? $conta->recebimentosAtivos()->orderByDesc('data_recebimento')
                        ->value('data_recebimento')
                    : null;
            }
            $conta->update($atualizacao);

            // Auditoria independente das linhas de parcelas (nao usa cascade de ajustes antigos).
            DB::table('contas_socios_renegociacoes')->insert([
                'conta_pagar_socio_id' => $pagar ? $conta->id : null,
                'conta_receber_socio_id' => $pagar ? null : $conta->id,
                'user_id' => $usuarioId,
                'valor_anterior' => DinheiroSocios::decimal($valorAntigo),
                'valor_novo' => DinheiroSocios::decimal($novoTotal),
                'valor_liquidado' => DinheiroSocios::decimal($totalLiquidado),
                'parcelas_antes_depois' => json_encode($historico, JSON_THROW_ON_ERROR),
                'motivo' => $motivo,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            return true;
        }, 3);
    }
}
