@extends('layouts.layout')

@section('content')

<div class="container cadastro feux-moderno feux-veiculos-clientes sos-ds-page sos-ds-p03b">

    <x-list-header
        title="VEÍCULOS DOS CLIENTES"
        eyebrow="Relacionamento / Frota"
        description="Encontre veículos pela placa ou responsável, sem confundir o veículo com o cadastro do modelo."
        icon="bi-car-front"
        create-route="veiculosclientes.create"
        create-text="Novo Veículo"
        create-icon="bi-plus-lg"
    />

    <section class="sos-ds-metrics" aria-label="Indicadores de veículos vinculados">
        <x-sos-ds.metric label="Veículos encontrados"
            :value="number_format($veiculosclientes->total(), 0, ',', '.')"
            icon="bi-car-front" hint="Total após os filtros" />
        <x-sos-ds.metric label="Nesta página" :value="$veiculosclientes->count()"
            icon="bi-list-ul" hint="Registros visíveis agora" tone="info" />
        <x-sos-ds.metric label="Filtros ativos"
            :value="(int) request()->filled('cliente') + (int) request()->filled('placa') + (int) request()->filled('veiculo') + (int) request()->filled('montadora') + (int) request()->filled('ano') + (int) request()->filled('cor')"
            icon="bi-funnel" hint="Cliente, placa, modelo e características" />
    </section>
    <section class="feux-vc-g19__resumo" aria-label="Resumo dos veículos encontrados">
        <div>
            <strong>{{ number_format($veiculosclientes->total(), 0, ',', '.') }}</strong>
            <span>{{ $veiculosclientes->total() === 1 ? 'veículo encontrado' : 'veículos encontrados' }}</span>
        </div>
        <p class="mb-0">Consulte placa, modelo, montadora e responsáveis. A edição mantém os vínculos oficiais.</p>
    </section>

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

    <section class="sos-ds-panel sos-ds-panel--filters" aria-label="Pesquisar veículos de clientes">
        <header class="sos-ds-panel__head">
            <h2 class="sos-ds-panel__title">Localizar veículo ou responsável</h2>
            <p class="sos-ds-panel__description">Use filtros combináveis de cliente, placa, modelo e características.</p>
        </header>
    <x-filtros-container
        action="{{ route('veiculosclientes.index') }}"
        id="filtros-veiculos-clientes"
        :collapsible="true"
        :expanded="request()->hasAny([
            'montadora',
            'ano',
            'cor'
        ])"
    >

        <x-slot:primary>

            <div class="row g-3 align-items-end">

                {{-- CLIENTE --}}
                <div class="col-12 col-md-4">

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
                        placeholder="Nome do cliente"
                        value="{{ request('cliente') }}"
                    >

                </div>

                {{-- PLACA --}}
                <div class="col-12 col-md-4">

                    <label
                        for="placa"
                        class="form-label"
                    >
                        <i class="bi bi-credit-card-2-front"></i>
                        Placa
                    </label>

                    <input
                        type="text"
                        name="placa"
                        id="placa"
                        class="filtros-container__input"
                        placeholder="Placa do veículo"
                        value="{{ request('placa') }}"
                    >

                </div>

                {{-- VEÍCULO --}}
                <div class="col-12 col-md-4">

                    <label
                        for="veiculo"
                        class="form-label"
                    >
                        <i class="bi bi-car-front"></i>
                        Veículo
                    </label>

                    <input
                        type="text"
                        name="veiculo"
                        id="veiculo"
                        class="filtros-container__input"
                        placeholder="Nome do veículo"
                        value="{{ request('veiculo') }}"
                    >

                </div>

            </div>

        </x-slot:primary>

        <x-slot:advanced>

            <div class="row g-3 align-items-end">

                {{-- MONTADORA --}}
                <div class="col-12 col-md-3">

                    <label
                        for="montadora"
                        class="form-label"
                    >
                        <i class="bi bi-building"></i>
                        Montadora
                    </label>

                    <select
                        name="montadora"
                        id="montadora"
                        class="filtros-container__select"
                    >

                        <option value="">
                            Todas as montadoras
                        </option>

                        @foreach ($montadoras as $montadora)

                            <option
                                value="{{ $montadora->id }}"
                                @selected(
                                    request('montadora')
                                    == $montadora->id
                                )
                            >
                                {{ $montadora->nome }}
                            </option>

                        @endforeach

                    </select>

                </div>

                {{-- ANO --}}
                <div class="col-12 col-md-3">

                    <label
                        for="ano"
                        class="form-label"
                    >
                        <i class="bi bi-calendar3"></i>
                        Ano
                    </label>

                    <input
                        type="text"
                        name="ano"
                        id="ano"
                        class="filtros-container__input"
                        placeholder="Ano"
                        value="{{ request('ano') }}"
                    >

                </div>

                {{-- COR --}}
                <div class="col-12 col-md-3">

                    <label
                        for="cor"
                        class="form-label"
                    >
                        <i class="bi bi-palette"></i>
                        Cor
                    </label>

                    <input
                        type="text"
                        name="cor"
                        id="cor"
                        class="filtros-container__input"
                        placeholder="Cor"
                        value="{{ request('cor') }}"
                    >

                </div>

                {{-- AÇÕES --}}
                <div class="col-12 col-md-3">

                    <div class="filtros-container__actions">

                        <button
                            type="submit"
                            class="btn btn-primary"
                            title="Filtrar veículos"
                        >
                            <i class="bi bi-search"></i>
                            Filtrar
                        </button>

                        <a
                            href="{{ route('veiculosclientes.index') }}"
                            class="btn btn-secondary"
                            title="Limpar filtros"
                        >
                            <i class="bi bi-x-lg"></i>
                        </a>

                    </div>

                </div>

            </div>

        </x-slot:advanced>

    </x-filtros-container>
    </section>

    @php
        $possuiFiltros = request()->hasAny([
            'cliente',
            'placa',
            'veiculo',
            'montadora',
            'ano',
            'cor',
        ]);
    @endphp

    @if ($veiculosclientes->isEmpty())

        <div
            class="alert alert-{{ $possuiFiltros ? 'warning' : 'info' }}"
        >

            <i
                class="bi {{ $possuiFiltros
                    ? 'bi-exclamation-triangle'
                    : 'bi-info-circle' }}"
            ></i>

            {{ $possuiFiltros
                ? 'Nenhum veículo encontrado com os filtros informados.'
                : 'Nenhum veículo de cliente cadastrado.' }}

        </div>

    @endif

    @if ($veiculosclientes->isNotEmpty())
        <section class="sos-ds-panel sos-ds-panel--results" aria-label="Resultados de veículos vinculados">
            <header class="sos-ds-panel__head">
                <h2 class="sos-ds-panel__title">Veículos e responsáveis</h2>
                <p class="sos-ds-panel__description">As ações de alteração e exclusão permanecem nas rotas e permissões oficiais.</p>
            </header>

        <div class="table-responsive d-none d-lg-block feux-vc-g19__desktop">

            <table
                class="table table-striped table-hover align-middle"
            >

                <thead>

                    <tr>
                        <th scope="col">ID</th>
                        <th scope="col">VEÍCULO</th>
                        <th scope="col">MONTADORA</th>
                        <th scope="col">PLACA</th>
                        <th scope="col">ANO</th>
                        <th scope="col">COR</th>
                        <th scope="col">RESPONSÁVEIS</th>
                        <th
                            scope="col"
                            class="text-center"
                        >
                            EDITAR
                        </th>
                        <th
                            scope="col"
                            class="text-center"
                        >
                            EXCLUIR
                        </th>
                    </tr>

                </thead>

                <tbody>

                    @foreach ($veiculosclientes as $veiculoscliente)

                        <tr>

                            {{-- ID --}}
                            <th scope="row">
                                {{ $veiculoscliente->id }}
                            </th>

                            {{-- VEÍCULO --}}
                            <td>

                                <i class="bi bi-car-front me-1"></i>

                                {{ $veiculoscliente
                                    ->veiculo
                                    ?->nome
                                    ?? 'N/A' }}

                            </td>

                            {{-- MONTADORA --}}
                            <td>

                                <i class="bi bi-building me-1"></i>

                                {{ $veiculoscliente
                                    ->veiculo
                                    ?->montadora
                                    ?->nome
                                    ?? 'N/A' }}

                            </td>

                            {{-- PLACA --}}
                            <td>

                                <i class="bi bi-credit-card-2-front me-1"></i>

                                {{ $veiculoscliente->placa ?? 'N/A' }}

                            </td>

                            {{-- ANO --}}
                            <td>

                                <i class="bi bi-calendar3 me-1"></i>

                                {{ $veiculoscliente->ano ?? 'N/A' }}

                            </td>

                            {{-- COR --}}
                            <td>

                                <i class="bi bi-palette me-1"></i>

                                {{ $veiculoscliente->cor ?? 'N/A' }}

                            </td>

                            {{-- RESPONSÁVEIS --}}
                            <td>

                                @if(
                                    $veiculoscliente
                                        ->clientes
                                        ->isNotEmpty()
                                )

                                    <div
                                        class="d-flex flex-wrap gap-1"
                                    >

                                        @foreach(
                                            $veiculoscliente->clientes
                                            as $cliente
                                        )

                                            <span
                                                class="badge text-bg-secondary"
                                                title="Cliente vinculado"
                                            >

                                                <i class="bi bi-person me-1"></i>

                                                {{ $cliente
                                                    ->pessoa
                                                    ?->nome
                                                    ?? 'Cliente sem nome' }}

                                            </span>

                                            <a
                                                href="{{ route('clientes.show', $cliente->id) }}"
                                                class="btn btn-sm btn-outline-primary"
                                                aria-label="Abrir ficha de {{ $cliente->pessoa?->nome ?? 'cliente sem nome' }}"
                                            >
                                                <i class="bi bi-person-vcard" aria-hidden="true"></i>
                                                Ficha do cliente
                                            </a>

                                        @endforeach

                                    </div>

                                @else

                                    <span
                                        class="text-body-secondary"
                                    >
                                        <i class="bi bi-person-x me-1"></i>
                                        Nenhum responsável
                                    </span>

                                @endif

                            </td>

                            {{-- EDITAR --}}
                            <td class="text-center">

                                <a
                                    href="{{ route(
                                        'veiculosclientes.edit',
                                        $veiculoscliente->id
                                    ) }}"
                                    class="btn btn-sm btn-primary"
                                    title="Editar veículo"
                                >
                                    <i class="bi bi-pencil-square"></i>
                                </a>

                            </td>

                            {{-- EXCLUIR --}}
                            <td class="text-center">

                                <form
                                    action="{{ route(
                                        'veiculosclientes.destroy',
                                        $veiculoscliente->id
                                    ) }}"
                                    method="POST"
                                    onsubmit="return confirm(
                                        'Tem certeza que deseja excluir este veículo?'
                                    );"
                                >

                                    @csrf
                                    @method('DELETE')

                                    <button
                                        type="submit"
                                        class="btn btn-sm btn-danger"
                                        title="Excluir veículo"
                                    >
                                        <i class="bi bi-trash3"></i>
                                    </button>

                                </form>

                            </td>

                        </tr>

                    @endforeach

                </tbody>

            </table>

        </div>

        {{-- G19: visual mobile adicional; a tabela e suas operacoes permanecem no desktop. --}}
        <section class="feux-vc-g19__mobile d-lg-none" aria-label="Veículos dos clientes em cartões">
            <div class="row g-3">
                @foreach ($veiculosclientes as $veiculoscliente)
                    <div class="col-12 col-md-6">
                        <article class="card feux-vc-g19__card h-100" aria-label="Veículo {{ $veiculoscliente->placa ?? $veiculoscliente->id }}">
                            <div class="card-body d-flex flex-column gap-3">
                                <div class="d-flex justify-content-between align-items-start gap-2">
                                    <div class="min-w-0">
                                        <h2 class="h6 mb-1 text-break">{{ $veiculoscliente->veiculo?->nome ?? 'Modelo não informado' }}</h2>
                                        <p class="small text-body-secondary mb-0 text-break">{{ $veiculoscliente->veiculo?->montadora?->nome ?? 'Montadora não informada' }}</p>
                                    </div>
                                    <span class="badge text-bg-secondary">#{{ $veiculoscliente->id }}</span>
                                </div>
                                <dl class="feux-vc-g19__dados mb-0">
                                    <div><dt>Placa</dt><dd class="fw-semibold">{{ $veiculoscliente->placa ?: 'Não informada' }}</dd></div>
                                    <div><dt>Ano</dt><dd>{{ $veiculoscliente->ano ?? 'Não informado' }}</dd></div>
                                    <div><dt>Cor</dt><dd>{{ $veiculoscliente->cor ?: 'Não informada' }}</dd></div>
                                </dl>
                                <div class="feux-vc-g19__responsaveis">
                                    <h3 class="h6 mb-2">Responsáveis</h3>
                                    @forelse ($veiculoscliente->clientes as $cliente)
                                        <a class="d-block text-break mb-2" href="{{ route('clientes.show', $cliente->id) }}">
                                            <i class="bi bi-person" aria-hidden="true"></i>
                                            {{ $cliente->pessoa?->nome ?? 'Cliente sem nome' }}
                                            <span class="small">· Abrir ficha</span>
                                        </a>
                                    @empty
                                        <span class="text-body-secondary small">Nenhum responsável vinculado.</span>
                                    @endforelse
                                </div>
                                <div class="feux-vc-g19__acoes mt-auto">
                                    <a href="{{ route('veiculosclientes.edit', $veiculoscliente->id) }}"
                                       class="btn btn-outline-primary" aria-label="Editar veículo {{ $veiculoscliente->placa ?? $veiculoscliente->id }}">
                                        <i class="bi bi-pencil-square" aria-hidden="true"></i> Editar
                                    </a>
                                    <form action="{{ route('veiculosclientes.destroy', $veiculoscliente->id) }}" method="POST"
                                          onsubmit="return confirm('Tem certeza que deseja excluir este veículo?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline-danger w-100"
                                                aria-label="Excluir veículo {{ $veiculoscliente->placa ?? $veiculoscliente->id }}">
                                            <i class="bi bi-trash3" aria-hidden="true"></i> Excluir
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </article>
                    </div>
                @endforeach
            </div>
        </section>

        @if ($veiculosclientes->hasPages())

            <div
                class="d-flex justify-content-center mt-4"
            >
                {{ $veiculosclientes->links() }}
            </div>

        @endif

        </section>
    @endif

</div>

@endsection
