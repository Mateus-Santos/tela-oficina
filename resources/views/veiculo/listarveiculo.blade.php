@extends('layouts.layout')

@section('content')

<div class="container cadastro feux-moderno feux-veiculos-g16 sos-ds-page sos-ds-p03b">

    <x-list-header
        title="MODELOS DE VEÍCULOS"
        eyebrow="Cadastros / Modelos"
        description="Organize modelos por montadora; placas e responsáveis ficam em Veículos dos Clientes."
        icon="bi-car-front"
        create-route="veiculos.create"
        create-text="Novo Veículo"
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

    <section class="sos-ds-metrics" aria-label="Indicadores do catálogo de veículos">
        <x-sos-ds.metric label="Modelos encontrados" :value="number_format($veiculos->total(), 0, ',', '.')"
            icon="bi-car-front" hint="Total considerando os filtros" />
        <x-sos-ds.metric label="Nesta página" :value="$veiculos->count()"
            icon="bi-list-ul" hint="Modelos listados agora" tone="info" />
        <x-sos-ds.metric label="Filtros ativos"
            :value="(int) request()->filled('veiculo') + (int) request()->filled('montadora')"
            icon="bi-funnel" hint="Modelo e montadora" />
    </section>
    <section class="sos-ds-panel sos-ds-panel--filters" aria-label="Filtrar modelos">
        <header class="sos-ds-panel__head">
            <h2 class="sos-ds-panel__title">Encontrar modelo</h2>
            <p class="sos-ds-panel__description">Pesquise o nome do modelo ou a montadora pelo filtro existente.</p>
        </header>
    <x-filtros-container
        action="{{ route('veiculos.index') }}"
        id="filtros-veiculos"
        :collapsible="false"
    >
        <div class="row g-3 align-items-end">

            <div class="col-12 col-md-5">
                <label for="veiculo" class="form-label">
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

            <div class="col-12 col-md-5">
                <label for="montadora" class="form-label">
                    <i class="bi bi-building"></i>
                    Montadora
                </label>

                <select
                    name="montadora"
                    id="montadora"
                    class="filtros-container__select"
                >
                    <option value="">Todas as montadoras</option>

                    @foreach ($montadoras as $montadora)
                        <option
                            value="{{ $montadora->id }}"
                            @selected(request('montadora') == $montadora->id)
                        >
                            {{ $montadora->nome }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-12 col-md-2">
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
                        href="{{ route('veiculos.index') }}"
                        class="btn btn-secondary"
                        title="Limpar filtros"
                    >
                        <i class="bi bi-x-lg"></i>
                    </a>

                </div>
            </div>

        </div>
    </x-filtros-container>
    </section>

    @php
        $possuiFiltros = request()->filled('veiculo') || request()->filled('montadora');
    @endphp

    {{-- G16: total real do paginator; nao inventar contagem global por filtro. --}}
    <div class="feux-veiculos-g16__summary" role="status">
        <span><strong>{{ number_format($veiculos->total(), 0, ',', '.') }}</strong> {{ $veiculos->total() === 1 ? 'veículo encontrado' : 'veículos encontrados' }}</span>
        @if ($possuiFiltros)<small>Resultado filtrado</small>@endif
    </div>

    @if ($veiculos->isEmpty())
        <div class="alert alert-{{ $possuiFiltros ? 'warning' : 'info' }}">
            <i class="bi {{ $possuiFiltros ? 'bi-exclamation-triangle' : 'bi-info-circle' }}"></i>

            {{ $possuiFiltros
                ? 'Nenhum veículo encontrado com os filtros informados.'
                : 'Nenhum veículo cadastrado.' }}
        </div>
    @endif

    @if ($veiculos->isNotEmpty())
        <section class="sos-ds-panel sos-ds-panel--results" aria-label="Resultados do catálogo">
            <header class="sos-ds-panel__head">
                <h2 class="sos-ds-panel__title">Modelos cadastrados</h2>
                <p class="sos-ds-panel__description">Edição e exclusão continuam sujeitas às regras do sistema.</p>
            </header>

        {{-- G16: a mesma consulta, as mesmas rotas e a mesma autorizacao Laravel. --}}
        <div class="feux-veiculos-g16__mobile d-lg-none" aria-label="Veículos encontrados">
            @foreach ($veiculos as $veiculo)
                <article class="feux-veiculos-g16__card">
                    <span class="feux-veiculos-g16__card-id">Veículo #{{ $veiculo->id }}</span>
                    <h2>{{ $veiculo->nome ?? 'N/A' }}</h2>
                    <p><i class="bi bi-building" aria-hidden="true"></i> Montadora: <strong>{{ $veiculo->montadora?->nome ?? 'N/A' }}</strong></p>
                    <div class="feux-veiculos-g16__card-actions">
                        <a href="{{ route('veiculos.edit', $veiculo->id) }}" class="btn btn-outline-primary" aria-label="Editar veículo #{{ $veiculo->id }}">
                            <i class="bi bi-pencil-square" aria-hidden="true"></i> Editar
                        </a>
                        <form action="{{ route('veiculos.destroy', $veiculo->id) }}" method="POST"
                            onsubmit="return confirm('Tem certeza que deseja excluir este veículo?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-outline-danger" aria-label="Excluir veículo #{{ $veiculo->id }}">
                                <i class="bi bi-trash3" aria-hidden="true"></i> Excluir
                            </button>
                        </form>
                    </div>
                </article>
            @endforeach
        </div>

        <div class="table-responsive feux-veiculos-g16__desktop d-none d-lg-block">

            <table class="table table-striped table-hover align-middle">

                <thead>
                    <tr>
                        <th scope="col">ID</th>
                        <th scope="col">MONTADORA</th>
                        <th scope="col">VEÍCULO</th>
                        <th scope="col" class="text-center">EDITAR</th>
                        <th scope="col" class="text-center">EXCLUIR</th>
                    </tr>
                </thead>

                <tbody>

                    @foreach ($veiculos as $veiculo)

                        <tr>

                            <th scope="row">
                                {{ $veiculo->id }}
                            </th>

                            <td>
                                <i class="bi bi-building"></i>
                                {{ $veiculo->montadora?->nome ?? 'N/A' }}
                            </td>

                            <td>
                                <i class="bi bi-car-front"></i>
                                {{ $veiculo->nome ?? 'N/A' }}
                            </td>

                            <td class="text-center">
                                <a
                                    href="{{ route('veiculos.edit', $veiculo->id) }}"
                                    class="btn btn-sm btn-primary"
                                    title="Editar veículo"
                                >
                                    <i class="bi bi-pencil-square"></i>
                                </a>
                            </td>

                            <td class="text-center">

                                <form
                                    action="{{ route('veiculos.destroy', $veiculo->id) }}"
                                    method="POST"
                                    onsubmit="return confirm('Tem certeza que deseja excluir este veículo?');"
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

        @if (method_exists($veiculos, 'hasPages') && $veiculos->hasPages())
            <div class="d-flex justify-content-center mt-4">
                {{ $veiculos->links() }}
            </div>
        @endif

        </section>
    @endif

</div>

@endsection
