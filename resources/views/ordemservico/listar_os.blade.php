@extends('layouts.layout')

@section('content')

<div class="container cadastro feux-moderno feux-os-g13">

    <x-list-header
        title="LISTAR ORDENS DE SERVIÇO"
        icon="bi-clipboard2-check"
        create-route="ordemservicos.create"
        create-text="Nova OS"
        create-icon="bi-plus-lg"
    />

    @if (session('success'))

        <div class="alert alert-success">

            <i class="bi bi-check-circle"></i>
            {{ session('success') }}

        </div>

    @endif

    @if (session('error'))

        <div class="alert alert-danger">

            <i class="bi bi-exclamation-triangle"></i>
            {{ session('error') }}

        </div>

    @endif

    <nav class="feux-os-g13__shortcuts" aria-label="Acesso ao núcleo do atendimento">
        <a class="btn btn-outline-primary" href="{{ route('notas.workspace') }}">
            <i class="bi bi-clipboard-check" aria-hidden="true"></i> Abrir Central de Notas e Atendimentos
        </a>
        <span>O.S. vinculadas são administradas pelo atendimento; esta listagem mantém as operações oficiais.</span>
    </nav>

    <x-filtros-container
        action="{{ route('ordemservicos.index') }}"
        id="filtros-os"
        :collapsible="true"
        :expanded="request()->hasAny([
            'id',
            'setor',
            'descricao',
            'data_inicio',
            'data_fim'
        ])"
    >

        <x-slot:primary>

            <div class="row g-3 align-items-end">

                <div class="col-12 col-md-3">

                    <label
                        for="cliente"
                        class="form-label"
                    >
                        <i class="bi bi-person"></i>
                        Cliente
                    </label>

                    <input
                        type="text"
                        name="cliente"
                        id="cliente"
                        class="filtros-container__input"
                        value="{{ request('cliente') }}"
                        placeholder="Nome do cliente"
                    >

                </div>

                <div class="col-12 col-md-3">

                    <label
                        for="placa"
                        class="form-label"
                    >
                        <i class="bi bi-credit-card-2-front"></i>
                        Placa do veículo
                    </label>

                    <input
                        type="text"
                        name="placa"
                        id="placa"
                        class="filtros-container__input"
                        value="{{ request('placa') }}"
                        placeholder="Placa do veículo"
                    >

                </div>

                <div class="col-12 col-md-2">

                    <label
                        for="status"
                        class="form-label"
                    >
                        <i class="bi bi-activity"></i>
                        Status
                    </label>

                    <select
                        name="status"
                        id="status"
                        class="filtros-container__select"
                    >

                        <option value="">
                            Aberta (padrão)
                        </option>

                        <option
                            value="todos"
                            @selected(request('status') === 'todos')
                        >
                            Todos
                        </option>

                        <option
                            value="aberta"
                            @selected(
                                request('status') === 'aberta'
                            )
                        >
                            Aberta
                        </option>

                        <option
                            value="finalizada"
                            @selected(
                                request('status') === 'finalizada'
                            )
                        >
                            Finalizada
                        </option>

                        <option
                            value="cancelada"
                            @selected(
                                request('status') === 'cancelada'
                            )
                        >
                            Cancelada
                        </option>

                    </select>

                </div>

                <div class="col-12 col-md-2">

                    <label
                        for="etapa_id"
                        class="form-label"
                    >
                        <i class="bi bi-signpost-split"></i>
                        Etapa
                    </label>

                    <select
                        name="etapa_id"
                        id="etapa_id"
                        class="filtros-container__select"
                    >

                        <option value="">
                            Todas as etapas
                        </option>

                        @foreach($etapas as $etapa)

                            <option
                                value="{{ $etapa->id }}"
                                @selected(
                                    (int) request('etapa_id')
                                    === $etapa->id
                                )
                            >
                                {{ $etapa->nome }}
                            </option>

                        @endforeach

                    </select>

                </div>

                <div class="col-12 col-md-2">

                    <div class="filtros-container__actions">

                        <button
                            type="submit"
                            class="btn btn-primary"
                        >
                            <i class="bi bi-search"></i>
                            Filtrar
                        </button>

                        <a
                            href="{{ route('ordemservicos.index') }}"
                            class="btn btn-secondary"
                            title="Limpar filtros"
                            aria-label="Limpar filtros de ordens de serviço"
                        >
                            <i class="bi bi-x-lg"></i>
                        </a>

                    </div>

                </div>

            </div>

        </x-slot:primary>

        <x-slot:advanced>

            <div class="row g-3">

                <div class="col-12 col-md-6 col-lg-3">

                    <label
                        for="id"
                        class="form-label"
                    >
                        ID
                    </label>

                    <input
                        type="number"
                        name="id"
                        min="1"
                        step="1"
                        inputmode="numeric"
                        id="id"
                        class="filtros-container__input"
                        value="{{ request('id') }}"
                        placeholder="Número da OS"
                    >

                </div>

                <div class="col-12 col-md-6 col-lg-3">

                    <label
                        for="setor"
                        class="form-label"
                    >
                        Setor
                    </label>

                    <select
                        name="setor"
                        id="setor"
                        class="filtros-container__select"
                    >

                        <option value="">
                            Todos os setores
                        </option>

                        @foreach ($setorservicos as $setor)

                            <option
                                value="{{ $setor->id }}"
                                @selected(
                                    (string) request('setor')
                                    === (string) $setor->id
                                )
                            >
                                {{ $setor->setor }}
                            </option>

                        @endforeach

                    </select>

                </div>

                <div class="col-12 col-md-6 col-lg-3">

                    <label
                        for="descricao"
                        class="form-label"
                    >
                        Descrição
                    </label>

                    <input
                        type="text"
                        name="descricao"
                        id="descricao"
                        class="filtros-container__input"
                        value="{{ request('descricao') }}"
                        placeholder="Descrição da OS"
                    >

                </div>

                <div class="col-12 col-md-6 col-lg-3">

                    <label
                        for="data_inicio"
                        class="form-label"
                    >
                        Data inicial
                    </label>

                    <input
                        type="date"
                        name="data_inicio"
                        id="data_inicio"
                        class="filtros-container__input"
                        value="{{ request('data_inicio') }}"
                    >

                </div>

                <div class="col-12 col-md-6 col-lg-3">

                    <label
                        for="data_fim"
                        class="form-label"
                    >
                        Data final
                    </label>

                    <input
                        type="date"
                        name="data_fim"
                        id="data_fim"
                        class="filtros-container__input"
                        value="{{ request('data_fim') }}"
                    >

                </div>

            </div>

        </x-slot:advanced>

    </x-filtros-container>

    <div class="d-flex flex-wrap align-items-center gap-2 small text-body-secondary mb-3" role="status">
        <i class="bi bi-info-circle" aria-hidden="true"></i>
        <span>
            {{ number_format($ordemservicos->total(), 0, ',', '.') }}
            {{ $ordemservicos->total() === 1 ? 'ordem de serviço encontrada' : 'ordens de serviço encontradas' }}.
            @if (!request()->filled('status'))
                Exibindo somente OS abertas por padrão.
            @endif
        </span>
    </div>

    @php

        $possuiFiltros = request()->hasAny([
            'id',
            'status',
            'etapa_id',
            'cliente',
            'placa',
            'setor',
            'descricao',
            'data_inicio',
            'data_fim',
        ]);

    @endphp

    @if ($ordemservicos->isEmpty())

        <div
            class="alert alert-{{ $possuiFiltros
                ? 'warning'
                : 'info' }}"
        >

            <i
                class="bi {{ $possuiFiltros
                    ? 'bi-exclamation-triangle'
                    : 'bi-info-circle' }}"
            ></i>

            {{ $possuiFiltros
                ? 'Nenhuma ordem de serviço encontrada com os filtros informados.'
                : 'Nenhuma ordem de serviço aberta no momento.' }}

        </div>

    @endif

    @if ($ordemservicos->isNotEmpty())

        <p class="feux-os-g13__scroll-hint d-lg-none" role="note">Deslize a tabela para o lado para consultar todos os campos e ações.</p>
        <div class="table-responsive feux-os-g13__table-wrap">

            <table
                class="table table-striped table-hover align-middle"
            >

                <thead>

                    <tr>

                        <th>ID</th>
                        <th>STATUS</th>
                        <th>ETAPA</th>
                        <th>DATA ABERTURA</th>
                        <th>CLIENTE</th>
                        <th>VEÍCULO</th>
                        <th>PLACA</th>
                        <th>DESCRIÇÃO</th>
                        <th>SETOR</th>
                        <th class="text-center">AÇÕES</th>

                    </tr>

                </thead>

                <tbody>

                    @foreach ($ordemservicos as $ordemservico)

                        @php

                            $statusClasse =
                                match ($ordemservico->status) {
                                    'aberta' =>
                                        'bg-primary',

                                    'finalizada' =>
                                        'bg-success',

                                    'cancelada' =>
                                        'bg-danger',

                                    default =>
                                        'bg-secondary',
                                };

                            $statusNome =
                                match ($ordemservico->status) {
                                    'aberta' =>
                                        'Aberta',

                                    'finalizada' =>
                                        'Finalizada',

                                    'cancelada' =>
                                        'Cancelada',

                                    default =>
                                        $ordemservico->status,
                                };

                        @endphp

                        <tr>

                            <td>

                                {{ $ordemservico->id }}

                            </td>

                            {{-- STATUS --}}

                            <td>

                                <span class="badge {{ $statusClasse }}">
                                    {{ $statusNome }}
                                </span>

                            </td>

                            {{-- ETAPA --}}

                            <td>

                                @livewire(
                                    'etapa-ordem-servico-selector',
                                    [
                                        'ordemServico' =>
                                            $ordemservico,
                                    ],
                                    key(
                                        'etapa-os-'
                                        . $ordemservico->id
                                    )
                                )

                            </td>

                            {{-- DATA ABERTURA --}}

                            <td>

                                {{ \Carbon\Carbon::parse(
                                    $ordemservico->data_abertura
                                )->format('d/m/Y H:i') }}

                            </td>

                            {{-- CLIENTE --}}

                            <td>

                                <i class="bi bi-person me-1"></i>

                                {{ $ordemservico
                                    ->cliente
                                    ?->pessoa
                                    ?->nome
                                    ?? 'N/A' }}

                            </td>

                            {{-- VEÍCULO --}}

                            <td>

                                @if(
                                    $ordemservico
                                        ->veiculosCliente
                                        ?->veiculo
                                )

                                    {{ $ordemservico
                                        ->veiculosCliente
                                        ->veiculo
                                        ->nome }}

                                    @if(
                                        $ordemservico
                                            ->veiculosCliente
                                            ->veiculo
                                            ->montadora
                                    )

                                        <br>

                                        <small class="text-muted">

                                            {{ $ordemservico
                                                ->veiculosCliente
                                                ->veiculo
                                                ->montadora
                                                ->nome }}

                                        </small>

                                    @endif

                                @else

                                    N/A

                                @endif

                            </td>

                            {{-- PLACA --}}

                            <td>

                                {{ $ordemservico
                                    ->veiculosCliente
                                    ?->placa
                                    ?? 'N/A' }}

                            </td>

                            {{-- DESCRIÇÃO --}}

                            <td>

                                {{ $ordemservico->descricao ?? 'N/A' }}

                            </td>

                            {{-- SETOR --}}

                            <td>

                                {{ $ordemservico
                                    ->setorServico
                                    ?->setor
                                    ?? 'N/A' }}

                            </td>

                            {{-- AÇÕES --}}

                            <td>

                                <div
                                    class="d-flex justify-content-center flex-wrap gap-2"
                                >

                                    <a href="{{ route('ordemservicos.anexos', $ordemservico) }}"
                                       class="btn btn-outline-primary btn-sm"
                                       aria-label="Anexos da OS #{{ $ordemservico->id }}" title="Anexos">
                                        <i class="bi bi-paperclip"></i>
                                    </a>
                                    @if($ordemservico->status === 'aberta')
                                        <a href="{{ route('ordemservicos.edit', $ordemservico) }}"
                                           class="btn btn-outline-secondary btn-sm"
                                           aria-label="Editar OS #{{ $ordemservico->id }}" title="Editar OS">
                                            <i class="bi bi-pencil-square"></i>
                                        </a>

                                        <form
                                            action="{{ route(
                                                'ordemservicos.finalizar',
                                                $ordemservico
                                            ) }}"
                                            method="POST"
                                            onsubmit="return confirm(
                                                'Deseja realmente finalizar esta Ordem de Serviço?'
                                            );"
                                        >

                                            @csrf

                                            <button
                                                type="submit"
                                                class="btn btn-success btn-sm"
                                                title="Finalizar O.S."
                                            >
                                                <i class="bi bi-check-circle"></i>
                                            </button>

                                        </form>

                                        <form
                                            action="{{ route(
                                                'ordemservicos.cancelar',
                                                $ordemservico
                                            ) }}"
                                            method="POST"
                                            onsubmit="return confirm(
                                                'Deseja realmente cancelar esta Ordem de Serviço?'
                                            );"
                                        >

                                            @csrf

                                            <button
                                                type="submit"
                                                class="btn btn-outline-danger btn-sm"
                                                title="Cancelar O.S."
                                            >
                                                <i class="bi bi-x-circle"></i>
                                            </button>

                                        </form>

                                    @endif

                                    <form
                                        action="{{ route(
                                            'ordemservicos.destroy',
                                            $ordemservico->id
                                        ) }}"
                                        method="POST"
                                        onsubmit="return confirm(
                                            'Tem certeza que deseja excluir esta Ordem de Serviço?'
                                        );"
                                    >

                                        @csrf
                                        @method('DELETE')

                                        <button
                                            type="submit"
                                            class="btn btn-danger btn-sm"
                                            title="Excluir O.S."
                                            @disabled(
                                                $ordemservico->status !== 'aberta'
                                            )
                                        >
                                            <i class="bi bi-trash"></i>
                                        </button>

                                    </form>

                                </div>

                            </td>

                        </tr>

                    @endforeach

                </tbody>

            </table>

        </div>

        @if ($ordemservicos->hasPages())

            <div class="d-flex justify-content-center mt-4">

                {{ $ordemservicos->links() }}

            </div>

        @endif

    @endif

</div>

@endsection
