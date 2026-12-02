<?php

namespace App\Actions\FinanceiroSocios;

use App\Models\ContaPagarSocio;
use App\Models\ContaReceberSocio;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * S02: reprograma parcelas de um total JA APROVADO, sem apagar movimentos,
 * mudar o principal ou perder IDs e historicos de renegociacoes.
 */
final class ReprogramarParcelasSocio
{
    public function execute(
        ContaPagarSocio|ContaReceberSocio $origem,
        array $dados,
        ?int $usuarioId = null
    ): array {
        $motivo = trim((string) ($dados['motivo'] ?? ''));
        if (mb_strlen($motivo) < 5 || mb_strlen($motivo) > 500) {
            throw new InvalidArgumentException('Informe o motivo da reprogramação (5 a 500 caracteres).');
        }

        return DB::transaction(function () use ($origem, $dados, $usuarioId, $motivo): array {
            $pagar = $origem instanceof ContaPagarSocio;
            $conta = $pagar
                ? ContaPagarSocio::query()->lockForUpdate()->findOrFail($origem->id)
                : ContaReceberSocio::query()->lockForUpdate()->findOrFail($origem->id);
            if ($conta->status === 'cancelada') {
                throw new InvalidArgumentException('Conta cancelada não pode ter parcelas reprogramadas.');
            }

            $atuais = $conta->parcelas()->orderBy('id')->lockForUpdate()->get();
            $entradas = $dados['parcelas'] ?? null;
            $novas = $dados['novas_parcelas'] ?? [];
            if (! is_array($entradas) || $atuais->isEmpty() || count($entradas) !== $atuais->count()
                || count($entradas) > 120 || ! is_array($novas) || count($novas) > 120) {
                throw new InvalidArgumentException('Informe todas as parcelas atuais e até 120 parcelas novas.');
            }

            $totalConta = DinheiroSocios::centavos((string) $conta->valor);
            $totalAntes = 0;
            $totalLiquidado = 0;
            $liquidadoPorId = [];
            $historicoPorId = [];
            $anterior = [];
            foreach ($atuais as $parcela) {
                $valor = DinheiroSocios::centavos((string) $parcela->valor);
                // Trava a movimentacao no mesmo pedido de alteracao da conta.
                $movimentos = $pagar
                    ? $parcela->pagamentos()->lockForUpdate()->get()
                    : $parcela->recebimentos()->lockForUpdate()->get();
                $liquidado = 0;
                foreach ($movimentos as $movimento) {
                    if ($movimento->estornado_em === null) {
                        $liquidado += DinheiroSocios::centavos((string) $movimento->valor);
                    }
                }
                if ($valor < $liquidado) {
                    throw new InvalidArgumentException('Parcela com total inferior ao liquidado; reprogramação bloqueada.');
                }
                $id = (int) $parcela->id;
                $liquidadoPorId[$id] = $liquidado;
                $historicoPorId[$id] = $movimentos->isNotEmpty();
                $totalAntes += $valor;
                $totalLiquidado += $liquidado;
                $anterior[] = [
                    'id' => $id, 'numero' => (int) $parcela->numero,
                    'valor' => DinheiroSocios::decimal($valor),
                    'vencimento' => $parcela->data_vencimento->format('Y-m-d'),
                    'liquidado' => DinheiroSocios::decimal($liquidado),
                ];
            }
            if ($totalAntes !== $totalConta || $totalLiquidado > $totalConta) {
                throw new InvalidArgumentException('Valores existentes inconsistentes; ajuste bloqueado.');
            }

            $mapa = $atuais->keyBy('id');
            $vistos = [];
            $preparadas = [];
            $arquivar = [];
            $totalNovo = 0;
            $novosAtivos = 0;
            $dataMinima = $pagar
                ? $conta->data_emissao->format('Y-m-d')
                : $conta->data_operacao->format('Y-m-d');

            foreach ($entradas as $linha) {
                if (! is_array($linha) || ! ctype_digit((string) ($linha['id'] ?? ''))) {
                    throw new InvalidArgumentException('Identificador da parcela inválido.');
                }
                $id = (int) $linha['id'];
                if ($id < 1 || isset($vistos[$id]) || ! $mapa->has($id)) {
                    throw new InvalidArgumentException('Parcela repetida ou de outra conta.');
                }
                $vistos[$id] = true;
                $parcela = $mapa->get($id);
                $remover = filter_var($linha['remover'] ?? false, FILTER_VALIDATE_BOOLEAN);
                if ($remover) {
                    if ($historicoPorId[$id] || $liquidadoPorId[$id] > 0) {
                        throw new InvalidArgumentException("Parcela #{$parcela->numero} possui histórico de movimentos; não pode ser removida.");
                    }
                    $arquivar[] = $parcela;
                    continue;
                }

                $novoValor = DinheiroSocios::centavos((string) ($linha['valor'] ?? ''));
                if ($novoValor < $liquidadoPorId[$id]) {
                    throw new InvalidArgumentException("Parcela #{$parcela->numero} ficaria abaixo do valor já pago/recebido.");
                }
                $vencimento = $this->validarData($linha['data_vencimento'] ?? '', $dataMinima);
                $preparadas[] = [$parcela, $novoValor, $vencimento];
                $totalNovo += $novoValor;
                $novosAtivos++;
            }
            if (count($vistos) !== $atuais->count()) {
                throw new InvalidArgumentException('Alguma parcela existente não foi enviada.');
            }

            $novasPreparadas = [];
            foreach ($novas as $linha) {
                if (! is_array($linha)) {
                    throw new InvalidArgumentException('Nova parcela inválida.');
                }
                $valor = DinheiroSocios::centavos((string) ($linha['valor'] ?? ''));
                if ($valor <= 0) {
                    throw new InvalidArgumentException('Uma nova parcela precisa ter valor positivo.');
                }
                $vencimento = $this->validarData($linha['data_vencimento'] ?? '', $dataMinima);
                $novasPreparadas[] = [$valor, $vencimento];
                $totalNovo += $valor;
                $novosAtivos++;
            }
            if ($novosAtivos < 1 || $novosAtivos > 120) {
                throw new InvalidArgumentException('É necessário manter de 1 a 120 parcelas ativas.');
            }
            if ($totalNovo !== $totalConta) {
                throw new InvalidArgumentException(sprintf(
                    'A soma das parcelas é R$ %s, mas o total da dívida é R$ %s. Redistribua antes de salvar.',
                    number_format($totalNovo / 100, 2, ',', '.'),
                    number_format($totalConta / 100, 2, ',', '.')
                ));
            }

            $modificadas = 0;
            $incluidas = 0;
            foreach ($preparadas as [$parcela, $valor, $vencimento]) {
                $decimal = DinheiroSocios::decimal($valor);
                if ((string) $parcela->valor !== $decimal
                    || $parcela->data_vencimento->format('Y-m-d') !== $vencimento) {
                    $parcela->update(['valor' => $decimal, 'data_vencimento' => $vencimento]);
                    $modificadas++;
                }
            }
            foreach ($arquivar as $parcela) {
                // Arquivamento: NUNCA DELETE. Preserva FK e auditorias antigas.
                $parcela->update(['arquivada_em' => now()]);
                $modificadas++;
            }
            // Numero nao reutilizavel, nem apos arquivamento (indice UNIQUE).
            $maxNumero = (int) DB::table($pagar ? 'parcelas_contas_pagar_socios' : 'parcelas_contas_receber_socios')
                ->where($pagar ? 'conta_pagar_socio_id' : 'conta_receber_socio_id', $conta->id)
                ->max('numero');
            foreach ($novasPreparadas as [$valor, $vencimento]) {
                $conta->parcelas()->create([
                    'numero' => ++$maxNumero,
                    'valor' => DinheiroSocios::decimal($valor),
                    'data_vencimento' => $vencimento,
                ]);
                $incluidas++;
            }

            if ($modificadas === 0 && $incluidas === 0) {
                return ['alteradas' => 0, 'incluidas' => 0, 'arquivadas' => 0];
            }
            $apos = [];
            $verificacao = 0;
            foreach ($conta->parcelas()->orderBy('numero')->lockForUpdate()->get() as $parcela) {
                $valor = DinheiroSocios::centavos((string) $parcela->valor);
                $verificacao += $valor;
                $apos[] = [
                    'id' => (int) $parcela->id, 'numero' => (int) $parcela->numero,
                    'valor' => DinheiroSocios::decimal($valor),
                    'vencimento' => $parcela->data_vencimento->format('Y-m-d'),
                ];
            }
            if ($verificacao !== $totalConta) {
                throw new InvalidArgumentException('Conferência final das parcelas falhou. Operação revertida.');
            }
            DB::table('parcelas_socios_reprogramacoes')->insert([
                'conta_pagar_socio_id' => $pagar ? $conta->id : null,
                'conta_receber_socio_id' => $pagar ? null : $conta->id,
                'user_id' => $usuarioId,
                'valor_total' => DinheiroSocios::decimal($totalConta),
                'valor_liquidado' => DinheiroSocios::decimal($totalLiquidado),
                'parcelas_antes' => json_encode($anterior, JSON_THROW_ON_ERROR),
                'parcelas_depois' => json_encode($apos, JSON_THROW_ON_ERROR),
                'motivo' => $motivo,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            return ['alteradas' => $modificadas, 'incluidas' => $incluidas, 'arquivadas' => count($arquivar)];
        }, 3);
    }

    private function validarData(mixed $valor, string $minima): string
    {
        $texto = (string) $valor;
        $data = DateTimeImmutable::createFromFormat('!Y-m-d', $texto);
        if (! $data || $data->format('Y-m-d') !== $texto || $texto < $minima) {
            throw new InvalidArgumentException('Vencimento inválido ou anterior à data da dívida.');
        }
        return $texto;
    }
}
