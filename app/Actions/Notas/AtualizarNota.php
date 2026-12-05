<?php

namespace App\Actions\Notas;

use App\Actions\Financeiro\SincronizarContaReceberComNota;
use App\Models\Nota;
use App\Models\NotasItem;
use App\Models\OrdemServico;
use App\Models\Produto;
use App\Models\VeiculosCliente;
use App\Services\Nota\CalculadorTotaisNota;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AtualizarNota
{
    public function __construct(
        private SincronizarContaReceberComNota $sincronizarContaReceberComNota,
        private CalculadorTotaisNota $calculadorTotaisNota
    ) {
    }

    public function execute(
        Nota $nota,
        array $dados
    ): Nota {
        return DB::transaction(
            function () use ($nota, $dados) {
                $nota = Nota::query()
                    ->lockForUpdate()
                    ->findOrFail(
                        $nota->id
                    );

                if (
                    $nota->status
                    !== 'Aberto'
                ) {
                    throw ValidationException::withMessages([
                        'nota' =>
                            'Somente notas com status Aberto podem ser editadas.',
                    ]);
                }

                $clienteId =
                    !empty($dados['cliente_id'])
                        ? (int) $dados['cliente_id']
                        : null;

                $veiculoClienteId =
                    !empty($dados['veiculo_cliente_id'])
                        ? (int) $dados['veiculo_cliente_id']
                        : null;

                $itens =
                    $dados['itens']
                    ?? [];

                // O.S. canceladas sao historico imutavel: nao participam do payload cobrado.
                $historicos = $nota->itensCancelados()->get()->keyBy('id');
                if ($historicos->isNotEmpty() && (
                    (int) $clienteId !== (int) $nota->cliente_id
                    || (int) $veiculoClienteId !== (int) $nota->veiculo_cliente_id)) {
                    throw ValidationException::withMessages(['nota' => 'Nao altere cliente ou veiculo de Nota com historico de O.S.']);
                }
                $itens = array_values(array_filter($itens, function (array $item) use ($historicos) {
                    $original = $historicos->get((int) ($item['id'] ?? 0));
                    if (!$original) return true;
                    if (($item['itemable_type'] ?? null) !== OrdemServico::class
                        || (int) ($item['itemable_id'] ?? 0) !== (int) $original->itemable_id) {
                        throw ValidationException::withMessages(['itens' => 'Nao e permitido trocar o vinculo da O.S. cancelada.']);
                    }
                    return false; // Cliente antigo pode enviar a linha; nunca altera seu historico.
                }));

                $this->validarClienteVeiculo(
                    $clienteId,
                    $veiculoClienteId
                );

                $this->validarProdutosDuplicados(
                    $itens
                );

                $totais =
                    $this->validarECalcularItens(
                        $nota,
                        $itens,
                        $clienteId,
                        $veiculoClienteId
                    );

                $nota->update([
                    'cliente_id' =>
                        $clienteId,

                    'veiculo_cliente_id' =>
                        $veiculoClienteId,

                    'km' =>
                        $dados['km'] ?? null,

                    'km_proxima_troca_oleo' =>
                        $dados['km_proxima_troca_oleo']
                        ?? null,

                    'subtotal' =>
                        $totais['subtotal'],

                    'desconto' =>
                        $totais['desconto'],

                    'total' =>
                        $totais['total'],
                ]);

                $idsEnviados =
                    collect($itens)
                        ->pluck('id')
                        ->filter()
                        ->map(
                            fn ($id) =>
                                (int) $id
                        )
                        ->values()
                        ->all();

                $idsEnviados = array_values(array_unique(array_merge($idsEnviados, $historicos->keys()->map(fn ($id) => (int) $id)->all())));
                $osRemovidas = $nota->itens()
                    ->where('itemable_type', OrdemServico::class)
                    ->when(!empty($idsEnviados),
                        fn ($q) => $q->whereNotIn('id', $idsEnviados))
                    ->exists();
                if ($osRemovidas) {
                    throw ValidationException::withMessages([
                        'itens' => 'Nao e permitido remover O.S. vinculada da Nota.'
                    ]);
                }

                if (!empty($idsEnviados)) {
                    $nota
                        ->itens()
                        ->whereNotIn(
                            'id',
                            $idsEnviados
                        )
                        ->delete();
                } else {
                    $nota
                        ->itens()
                        ->delete();
                }

                foreach ($itens as $dadosItem) {
                    $this->salvarItem(
                        $nota,
                        $dadosItem
                    );
                }

                /*
                 * =====================================================
                 * SINCRONIZAÇÃO FINANCEIRA
                 * =====================================================
                 *
                 * Se a Nota já possuir Conta a Receber:
                 *
                 * - valor da Conta acompanha o novo total;
                 * - parcelas são ajustadas;
                 * - recebimentos ativos são preservados;
                 * - novo total abaixo do recebido é bloqueado.
                 *
                 * Como estamos dentro da mesma transaction,
                 * qualquer erro desfaz também a alteração da Nota.
                 */
                $nota->refresh();

                $this
                    ->sincronizarContaReceberComNota
                    ->execute(
                        $nota
                    );

                return $nota->fresh([
                    'cliente.pessoa',
                    'veiculosCliente',
                    'itens.itemable',
                    'contaReceber.parcelas',
                ]);
            }
        );
    }

    private function validarClienteVeiculo(
        ?int $clienteId,
        ?int $veiculoClienteId
    ): void {
        if (!$veiculoClienteId) {
            return;
        }

        if (!$clienteId) {
            throw ValidationException::withMessages([
                'cliente_id' =>
                    'Selecione o cliente responsável pelo veículo.',
            ]);
        }

        $vinculoExiste =
            VeiculosCliente::query()
                ->whereKey(
                    $veiculoClienteId
                )
                ->whereHas(
                    'clientes',
                    function ($query) use ($clienteId) {
                        $query->where(
                            'clientes.id',
                            $clienteId
                        );
                    }
                )
                ->exists();

        if (!$vinculoExiste) {
            throw ValidationException::withMessages([
                'veiculo_cliente_id' =>
                    'O cliente informado não está vinculado ao veículo selecionado.',
            ]);
        }
    }

    private function validarProdutosDuplicados(
        array $itens
    ): void {
        $produtos = [];

        foreach ($itens as $index => $item) {
            if (
                ($item['itemable_type'] ?? null)
                !== Produto::class
            ) {
                continue;
            }

            $produtoId =
                (int) (
                    $item['itemable_id']
                    ?? 0
                );

            if (!$produtoId) {
                continue;
            }

            if (isset($produtos[$produtoId])) {
                throw ValidationException::withMessages([
                    "itens.{$index}.itemable_id" =>
                        'O mesmo produto não pode ser adicionado mais de uma vez à Nota.',
                ]);
            }

            $produtos[$produtoId] =
                true;
        }
    }

    private function validarECalcularItens(
        Nota $nota,
        array $itens,
        ?int $clienteId,
        ?int $veiculoClienteId
    ): array {
        foreach ($itens as $index => $dadosItem) {
            if (!empty($dadosItem['id'])) {
                $itemPertence =
                    NotasItem::query()
                        ->whereKey(
                            $dadosItem['id']
                        )
                        ->where(
                            'nota_id',
                            $nota->id
                        )
                        ->first();

                if (!$itemPertence) {
                    throw ValidationException::withMessages([
                        "itens.{$index}.id" =>
                            'Um dos itens enviados não pertence a esta Nota.',
                    ]);
                }
                if ($itemPertence->itemable_type === OrdemServico::class
                    && ($dadosItem['itemable_type'] !== OrdemServico::class
                        || (int) $dadosItem['itemable_id'] !== (int) $itemPertence->itemable_id)) {
                    throw ValidationException::withMessages([
                        "itens.{$index}.id" => 'Nao e permitido trocar o vinculo da O.S. nesta Nota.',
                    ]);
                }
            }

            $tipo =
                $dadosItem['itemable_type'];

            $itemId =
                (int) $dadosItem['itemable_id'];

            $quantidade =
                (int) $dadosItem['quantidade'];

            $valorUnitario =
                (float) $dadosItem['valor_unitario'];

            $desconto =
                (float) (
                    $dadosItem['desconto']
                    ?? 0
                );

            if (
                $tipo
                === Produto::class
            ) {
                $produtoExiste =
                    Produto::query()
                        ->whereKey(
                            $itemId
                        )
                        ->exists();

                if (!$produtoExiste) {
                    throw ValidationException::withMessages([
                        "itens.{$index}.itemable_id" =>
                            'O produto informado não existe.',
                    ]);
                }
            }

            if (
                $tipo
                === OrdemServico::class
            ) {
                if ($itemId < 0) {
                    \App\Services\Nota\OsRascunhoNaNota::validar(
                        $dadosItem, $clienteId, $veiculoClienteId,
                        "itens.{$index}.itemable_id"
                    );
                } else {
                    $this->validarOrdemServico(
                        $nota, $itemId, $index, $clienteId, $veiculoClienteId
                    );
                }
            }

            $totaisItem =
                $this
                    ->calculadorTotaisNota
                    ->calcularItem(
                        $quantidade,
                        $valorUnitario,
                        $desconto
                    );

            if (
                $this
                    ->calculadorTotaisNota
                    ->paraCentavos(
                        $desconto
                    )
                >
                $this
                    ->calculadorTotaisNota
                    ->paraCentavos(
                        $totaisItem['subtotal']
                    )
            ) {
                throw ValidationException::withMessages([
                    "itens.{$index}.desconto" =>
                        'O desconto do item não pode ser maior que o valor do item.',
                ]);
            }
        }

        $itensNormalizados = array_map(
            static fn (array $item): array => [
                'quantidade' =>
                    (int) $item['quantidade'],

                'valor_unitario' =>
                    (float) $item['valor_unitario'],

                'desconto' =>
                    (float) ($item['desconto'] ?? 0),
            ],
            $itens
        );

        return $this
            ->calculadorTotaisNota
            ->calcularItens(
                $itensNormalizados
            );
    }

    private function validarOrdemServico(
        Nota $nota,
        int $ordemServicoId,
        int $index,
        ?int $clienteId,
        ?int $veiculoClienteId
    ): void {
        $ordemServico =
            OrdemServico::query()
                ->select([
                    'id',
                    'cliente_id',
                    'veiculo_cliente_id',
                    'status',
                ])
                ->find(
                    $ordemServicoId
                );

        if (!$ordemServico) {
            throw ValidationException::withMessages([
                "itens.{$index}.itemable_id" =>
                    'A Ordem de Serviço informada não existe.',
            ]);
        }

        if ($ordemServico->status === 'cancelada') {
            throw ValidationException::withMessages([
                "itens.{$index}.itemable_id" => 'O.S. cancelada nao pode voltar a cobranca. Crie uma nova O.S.',
            ]);
        }

        $vinculoOutraNota =
            NotasItem::query()
                ->where(
                    'itemable_type',
                    OrdemServico::class
                )
                ->where(
                    'itemable_id',
                    $ordemServicoId
                )
                ->where(
                    'nota_id',
                    '!=',
                    $nota->id
                )
                ->first();

        if ($vinculoOutraNota) {
            throw ValidationException::withMessages([
                "itens.{$index}.itemable_id" =>
                    "A Ordem de Serviço #{$ordemServicoId} já está vinculada à Nota #{$vinculoOutraNota->nota_id}.",
            ]);
        }

        if (
            $clienteId
            && $ordemServico->cliente_id
            && (int) $ordemServico->cliente_id
                !== $clienteId
        ) {
            throw ValidationException::withMessages([
                "itens.{$index}.itemable_id" =>
                    'A Ordem de Serviço pertence a outro cliente.',
            ]);
        }

        if (
            $veiculoClienteId
            && $ordemServico->veiculo_cliente_id
            && (int) $ordemServico->veiculo_cliente_id
                !== $veiculoClienteId
        ) {
            throw ValidationException::withMessages([
                "itens.{$index}.itemable_id" =>
                    'A Ordem de Serviço pertence a outro veículo.',
            ]);
        }
    }

    private function salvarItem(
        Nota $nota,
        array $dadosItem
    ): NotasItem {
        $itemId =
            $dadosItem['id']
            ?? null;

        $quantidade =
            (int) $dadosItem['quantidade'];

        $valorUnitario =
            (float) $dadosItem['valor_unitario'];

        $desconto =
            (float) (
                $dadosItem['desconto']
                ?? 0
            );

        $totaisItem =
            $this
                ->calculadorTotaisNota
                ->calcularItem(
                    $quantidade,
                    $valorUnitario,
                    $desconto
                );

        if ($dadosItem['itemable_type'] === OrdemServico::class
            && (int) $dadosItem['itemable_id'] < 0) {
            $novaOs = \App\Services\Nota\OsRascunhoNaNota::criar(
                $nota, $dadosItem, auth()->id()
            );
            $dadosItem['itemable_id'] = $novaOs->id;
        }

        $dadosParaSalvar = [
            'nota_id' =>
                $nota->id,

            'itemable_type' =>
                $dadosItem['itemable_type'],

            'itemable_id' =>
                $dadosItem['itemable_id'],

            'descricao' =>
                $dadosItem['descricao'],

            'quantidade' =>
                $quantidade,

            'valor_unitario' =>
                $valorUnitario,

            'desconto' =>
                $desconto,

            'valor_total' =>
                $totaisItem['total'],

            'garantia_dias' =>
                null,

            'garantia_inicio' =>
                null,

            'garantia_fim' =>
                null,
        ];

        if (
            !empty(
                $dadosItem['garantia_dias']
            )
            && (int) $dadosItem['garantia_dias'] > 0
        ) {
            $garantiaDias =
                (int) $dadosItem['garantia_dias'];

            $dadosParaSalvar['garantia_dias'] =
                $garantiaDias;

            $dadosParaSalvar['garantia_inicio'] =
                now()->format('Y-m-d');

            $dadosParaSalvar['garantia_fim'] =
                now()
                    ->addDays(
                        $garantiaDias
                    )
                    ->format('Y-m-d');
        }

        if ($itemId) {
            $item = NotasItem::query()
                ->whereKey($itemId)
                ->where(
                    'nota_id',
                    $nota->id
                )
                ->first();

            if (!$item) {
                throw ValidationException::withMessages([
                    'itens' =>
                        'Um dos itens enviados para atualização não pertence a esta Nota.',
                ]);
            }

            $item->update(
                $dadosParaSalvar
            );

            return $item;
        }

        return NotasItem::create(
            $dadosParaSalvar
        );
    }
}
