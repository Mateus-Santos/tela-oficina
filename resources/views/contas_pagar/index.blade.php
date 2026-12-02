@extends('layouts.layout')

@section('content')
<div class="container cadastro feux-moderno sos-ds-page sos-ds-p03d sos-ds-p03d--list sos-ds-p03d--pagaveis" data-feux-cp-g23 data-feux-cp-g23-list>
    <x-list-header
        title="LISTAR CONTAS A PAGAR"
        icon="bi-wallet2"
        eyebrow="Financeiro / Pagamentos"
        description="Confira vencimentos e saldos sem perder o histórico de cada parcela."
        create-route="contas-pagar.create"
        create-text="Nova Conta"
        create-icon="bi-plus-lg"
    />

    {{-- G23: atalhos apenas de navegacao; status e valores originais preservados. --}}
    <nav class="feux-cp-g23__nav sos-ds-p03d__nav" aria-label="Seções de contas a pagar">
        <a href="#feux-cp-g23-resumo"><i class="bi bi-graph-up" aria-hidden="true"></i> Resumo</a>
        <a href="#feux-cp-g23-filtros"><i class="bi bi-funnel" aria-hidden="true"></i> Filtros</a>
        <a href="#feux-cp-g23-agenda"><i class="bi bi-calendar-check" aria-hidden="true"></i> Agenda</a>
    </nav>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle me-2"></i>
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-triangle me-2"></i>
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="row g-3 mb-4 feux-cp-g23__resumo sos-ds-p03d__summary" role="group" aria-label="Indicadores de contas a pagar" id="feux-cp-g23-resumo">
        <div class="col-12 col-md-6 col-xl-3">
            <div class="card h-100 shadow-sm border-0">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-muted small text-uppercase">Total</div>
                            <div class="fs-4 fw-bold">
                                R$ {{ number_format($resumo['total'], 2, ',', '.') }}
                            </div>
                        </div>
                        <i class="bi bi-cash-stack fs-2 text-muted"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-md-6 col-xl-3">
            <div class="card h-100 shadow-sm border-0">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-muted small text-uppercase">Pago</div>
                            <div class="fs-4 fw-bold text-success">
                                R$ {{ number_format($resumo['total_pago'], 2, ',', '.') }}
                            </div>
                        </div>
                        <i class="bi bi-check-circle fs-2 text-success"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-md-6 col-xl-3">
            <div class="card h-100 shadow-sm border-0">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-muted small text-uppercase">Em aberto</div>
                            <div class="fs-4 fw-bold">
                                R$ {{ number_format($resumo['total_em_aberto'], 2, ',', '.') }}
                            </div>
                        </div>
                        <i class="bi bi-hourglass-split fs-2 text-muted"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-md-6 col-xl-3">
            <div class="card h-100 shadow-sm border-0">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-muted small text-uppercase">Vencido</div>
                            <div class="fs-4 fw-bold text-danger">
                                R$ {{ number_format($resumo['total_vencido'], 2, ',', '.') }}
                            </div>
                        </div>
                        <i class="bi bi-exclamation-circle fs-2 text-danger"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <section class="sos-ds-p03d__filters" aria-labelledby="sos-p03d-pagar-filtros">
        <header class="sos-ds-p03d__section-head">
            <h2 id="sos-p03d-pagar-filtros">Refinar pagamentos</h2>
            <p>Consulte as parcelas por descrição, fornecedor, situação ou período.</p>
        </header>
    <span id="feux-cp-g23-filtros" class="feux-cp-g23__anchor" aria-hidden="true"></span>
    <x-filtros-container action="{{ route('contas-pagar.index') }}">
        <div class="row g-3">
            <div class="col-12 col-md-4">
                <label for="descricao" class="form-label">Descrição</label>
                <input
                    type="text"
                    name="descricao"
                    id="descricao"
                    class="form-control"
                    value="{{ request('descricao') }}"
                    placeholder="Buscar por descrição..."
                >
            </div>

            <div class="col-12 col-md-4">
                <label for="fornecedor_id" class="form-label">Fornecedor</label>
                <select name="fornecedor_id" id="fornecedor_id" class="form-select">
                    <option value="">Todos os fornecedores</option>
                    @foreach($fornecedores as $fornecedor)
                        <option
                            value="{{ $fornecedor->id }}"
                            @selected(request('fornecedor_id') == $fornecedor->id)
                        >
                            {{ $fornecedor->nome }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-12 col-md-4">
                <label for="status" class="form-label">Status</label>
                <select name="status" id="status" class="form-select">
                    <option value="">Pendentes</option>
                    <option value="aberta" @selected(request('status') === 'aberta')>Aberta</option>
                    <option value="parcialmente_paga" @selected(request('status') === 'parcialmente_paga')>Parcialmente paga</option>
                    <option value="paga" @selected(request('status') === 'paga')>Paga</option>
                    <option value="vencida" @selected(request('status') === 'vencida')>Vencida</option>
                    <option value="cancelada" @selected(request('status') === 'cancelada')>Cancelada</option>
                    <option value="todas" @selected(request('status') === 'todas')>Todas</option>
                </select>
            </div>

            <div class="col-12 col-md-6">
                <label for="data_emissao_inicio" class="form-label">Emissão inicial</label>
                <input
                    type="date"
                    name="data_emissao_inicio"
                    id="data_emissao_inicio"
                    class="form-control"
                    value="{{ request('data_emissao_inicio') }}"
                >
            </div>

            <div class="col-12 col-md-6">
                <label for="data_emissao_fim" class="form-label">Emissão final</label>
                <input
                    type="date"
                    name="data_emissao_fim"
                    id="data_emissao_fim"
                    class="form-control"
                    value="{{ request('data_emissao_fim') }}"
                >
            </div>

            <div class="col-12 col-md-6">
                <label for="data_vencimento_inicio" class="form-label">Vencimento inicial</label>
                <input
                    type="date"
                    name="data_vencimento_inicio"
                    id="data_vencimento_inicio"
                    class="form-control"
                    value="{{ request('data_vencimento_inicio') }}"
                >
            </div>

            <div class="col-12 col-md-6">
                <label for="data_vencimento_fim" class="form-label">Vencimento final</label>
                <input
                    type="date"
                    name="data_vencimento_fim"
                    id="data_vencimento_fim"
                    class="form-control"
                    value="{{ request('data_vencimento_fim') }}"
                >
            </div>

            <div class="col-12 d-flex justify-content-end gap-2">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-search me-1"></i>
                    Filtrar
                </button>

                <a href="{{ route('contas-pagar.index') }}" class="btn btn-outline-secondary">
                    <i class="bi bi-x-lg me-1"></i>
                    Limpar
                </a>
            </div>
        </div>
    </x-filtros-container>
    </section>

    <header class="sos-ds-p03d__section-head sos-ds-p03d__section-head--agenda">
        <h2>Agenda de pagamentos</h2>
        <p>Vencimentos e saldos apurados pelo servidor, com ações por permissão.</p>
    </header>
    @if($parcelasPagar->isEmpty())
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center py-5">
                <i class="bi bi-wallet2 fs-1 text-muted"></i>

                <h5 class="mt-3">
                    Nenhuma parcela encontrada
                </h5>

                @if(request()->hasAny([
                    'descricao',
                    'fornecedor_id',
                    'status',
                    'data_emissao_inicio',
                    'data_emissao_fim',
                    'data_vencimento_inicio',
                    'data_vencimento_fim'
                ]))
                    <p class="text-muted mb-3">
                        Nenhuma parcela corresponde aos filtros informados.
                    </p>

                    <a
                        href="{{ route('contas-pagar.index') }}"
                        class="btn btn-outline-secondary"
                    >
                        <i class="bi bi-x-lg me-1"></i>
                        Limpar filtros
                    </a>
                @else
                    <p class="text-muted mb-3">
                        Não existem parcelas pendentes para pagamento.
                    </p>
                @endif
            </div>
        </div>
    @else
        @php
            $gruposPorVencimento = $parcelasPagar
                ->getCollection()
                ->groupBy(
                    fn ($parcela) =>
                        $parcela
                            ->data_vencimento
                            ->format('Y-m-d')
                );
        @endphp

        <div class="d-flex align-items-center justify-content-between mb-3" id="feux-cp-g23-agenda">
            <div>
                <h3 class="mb-1 sos-ds-p03d__group-count">
                    Vencimentos encontrados
                </h3>

                <div class="text-muted small">
                    {{ $parcelasPagar->total() }}
                    {{ $parcelasPagar->total() === 1 ? 'parcela encontrada' : 'parcelas encontradas' }}
                </div>
            </div>
        </div>

        @foreach($gruposPorVencimento as $parcelasDoDia)
            @php
                $dataVencimento =
                    $parcelasDoDia
                        ->first()
                        ->data_vencimento;

                $totalGrupo =
                    $parcelasDoDia->sum(
                        fn ($parcela) =>
                            (float) $parcela->valor
                    );

                $pagoGrupo =
                    $parcelasDoDia->sum(
                        fn ($parcela) =>
                            (float) (
                                $parcela->valor_pago
                                ?? 0
                            )
                    );

                $saldoGrupo =
                    $parcelasDoDia->sum(
                        fn ($parcela) => max(
                            0,
                            round(
                                (float)
                                    $parcela->valor
                                - (float) (
                                    $parcela
                                        ->valor_pago
                                    ?? 0
                                ),
                                2
                            )
                        )
                    );

                $estaVencido =
                    $dataVencimento
                        ->isBefore(today())
                    && $saldoGrupo > 0;

                $venceHoje =
                    $dataVencimento->isToday()
                    && $saldoGrupo > 0;
            @endphp

            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white border-bottom py-3">
                    <div class="row align-items-center g-3">
                        <div class="col-12 col-lg-4">
                            <div class="d-flex align-items-center gap-2">
                                @if($estaVencido)
                                    <i class="bi bi-exclamation-circle-fill text-danger fs-4"></i>
                                @elseif($venceHoje)
                                    <i class="bi bi-calendar-event-fill text-warning fs-4"></i>
                                @else
                                    <i class="bi bi-calendar3 text-primary fs-4"></i>
                                @endif

                                <div>
                                    <div class="fw-bold fs-5">
                                        {{ $dataVencimento->format('d/m/Y') }}
                                    </div>

                                    <div class="small text-muted">
                                        {{ $parcelasDoDia->count() }}
                                        {{ $parcelasDoDia->count() === 1 ? 'parcela' : 'parcelas' }}

                                        @if($estaVencido)
                                            <span class="badge bg-danger ms-1">
                                                VENCIDO
                                            </span>
                                        @elseif($venceHoje)
                                            <span class="badge bg-warning text-dark ms-1">
                                                VENCE HOJE
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-12 col-lg-8">
                            <div class="row g-2 text-lg-end">
                                <div class="col-4">
                                    <div class="small text-muted">
                                        Total
                                    </div>

                                    <div class="fw-bold">
                                        R$ {{ number_format($totalGrupo, 2, ',', '.') }}
                                    </div>
                                </div>

                                <div class="col-4">
                                    <div class="small text-muted">
                                        Pago
                                    </div>

                                    <div class="fw-bold text-success">
                                        R$ {{ number_format($pagoGrupo, 2, ',', '.') }}
                                    </div>
                                </div>

                                <div class="col-4">
                                    <div class="small text-muted">
                                        Saldo
                                    </div>

                                    <div class="fw-bold {{ $estaVencido ? 'text-danger' : '' }}">
                                        R$ {{ number_format($saldoGrupo, 2, ',', '.') }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="table-responsive feux-cp-g23__agenda-table">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th class="ps-3">Conta</th>
                                <th>Parcela</th>
                                <th>Descrição</th>
                                <th>Fornecedor</th>
                                <th>Valor</th>
                                <th>Pago</th>
                                <th>Saldo</th>
                                <th>Status</th>
                                <th class="text-end pe-3">
                                    Ações
                                </th>
                            </tr>
                        </thead>

                        <tbody>
                            @foreach($parcelasDoDia as $parcela)
                                @php
                                    $conta =
                                        $parcela->contaPagar;

                                    $valorParcela =
                                        (float)
                                            $parcela->valor;

                                    $valorPago =
                                        (float) (
                                            $parcela
                                                ->valor_pago
                                            ?? 0
                                        );

                                    $saldo = max(
                                        0,
                                        round(
                                            $valorParcela
                                            - $valorPago,
                                            2
                                        )
                                    );

                                    $estaCancelada =
                                        $conta->status
                                        === 'cancelada';

                                    $estaPaga =
                                        !$estaCancelada
                                        && $saldo <= 0;

                                    $estaVencida =
                                        !$estaCancelada
                                        && !$estaPaga
                                        && $parcela
                                            ->data_vencimento
                                            ->isBefore(
                                                today()
                                            );

                                    $estaParcial =
                                        !$estaCancelada
                                        && !$estaPaga
                                        && $valorPago > 0;

                                    $totalParcelas =
                                        $conta
                                            ->parcelas_count
                                        ?? 1;
                                @endphp

                                <tr>
                                    <td class="ps-3 text-nowrap">
                                        #{{ str_pad($conta->id, 6, '0', STR_PAD_LEFT) }}
                                    </td>

                                    <td class="text-nowrap">
                                        <span class="fw-semibold">
                                            {{ $parcela->numero }}/{{ $totalParcelas }}
                                        </span>
                                    </td>

                                    <td>
                                        <div class="fw-semibold">
                                            {{ $conta->descricao }}
                                        </div>

                                        @if($conta->categoriaFinanceira)
                                            <div class="small text-muted">
                                                {{ $conta->categoriaFinanceira->nome }}
                                            </div>
                                        @endif
                                    </td>

                                    <td>
                                        @if($conta->fornecedor)
                                            {{ $conta->fornecedor->nome }}
                                        @else
                                            <span class="text-muted">
                                                Não informado
                                            </span>
                                        @endif
                                    </td>

                                    <td class="fw-semibold text-nowrap">
                                        R$ {{ number_format($valorParcela, 2, ',', '.') }}
                                    </td>

                                    <td class="text-success text-nowrap">
                                        R$ {{ number_format($valorPago, 2, ',', '.') }}
                                    </td>

                                    <td class="fw-semibold text-nowrap {{ $estaVencida ? 'text-danger' : '' }}">
                                        R$ {{ number_format($saldo, 2, ',', '.') }}
                                    </td>

                                    <td>
                                        @if($estaCancelada)
                                            <span class="badge bg-secondary">
                                                Cancelada
                                            </span>
                                        @elseif($estaPaga)
                                            <span class="badge bg-success">
                                                Paga
                                            </span>
                                        @elseif($estaVencida)
                                            <span class="badge bg-danger">
                                                Vencida
                                            </span>
                                        @elseif($estaParcial)
                                            <span class="badge bg-warning text-dark">
                                                Parcial
                                            </span>
                                        @else
                                            <span class="badge bg-primary">
                                                Aberta
                                            </span>
                                        @endif
                                    </td>

                                    <td class="text-end pe-3">
                                        <div class="btn-group" role="group">
                                            <a
                                                href="{{ route('contas-pagar.show', $conta) }}"
                                                class="btn btn-sm btn-outline-primary"
                                                title="Visualizar conta"
                                            >
                                                <i class="bi bi-eye"></i>
                                            </a>

                                            @if(!$estaCancelada)
                                                <a
                                                    href="{{ route('contas-pagar.edit', $conta) }}"
                                                    class="btn btn-sm btn-outline-secondary"
                                                    title="Editar conta"
                                                >
                                                    <i class="bi bi-pencil"></i>
                                                </a>

                                                @if(!$estaPaga && $saldo > 0)
                                                    <a
                                                        href="{{ route('contas-pagar.show', $conta) }}"
                                                        class="btn btn-sm {{ $estaVencida ? 'btn-outline-danger' : 'btn-outline-success' }}"
                                                        title="{{ $estaVencida ? 'Registrar pagamento de parcela vencida' : 'Registrar pagamento' }}"
                                                    >
                                                        <i class="bi bi-cash-coin"></i>
                                                    </a>
                                                @endif
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endforeach

        <div class="mt-4">
            {{ $parcelasPagar->links() }}
        </div>
    @endif

</div>
@endsection
