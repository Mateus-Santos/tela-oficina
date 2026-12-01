@extends('layouts.layout')

@section('content')
<div class="container cadastro feux-moderno feux-montadoras-g17">
    {{-- VUE-P01A: dados apenas da pagina ja autorizada/paginada pelo Laravel. --}}
    @php
        $montadorasVue = $montadoras->getCollection()->map(static fn ($montadora) => [
            'id' => $montadora->id,
            'nome' => $montadora->nome,
            'edit' => route('montadoras.edit', $montadora->id),
            'destroy' => route('montadoras.destroy', $montadora->id),
        ])->values();
    @endphp
    <div id="sos-montadoras-vue" class="sos-montadoras-vue"
        data-page="index"
        data-index-url="{{ route('montadoras.index') }}"
        data-create-url="{{ route('montadoras.create') }}"
        data-veiculos-url="{{ route('veiculos.index') }}"
        data-nome="{{ request('nome') }}"
        data-total="{{ $montadoras->total() }}"
        data-filtered="{{ request()->filled('nome') ? '1' : '0' }}"
        data-success="{{ session('success') }}"
        data-error="{{ session('error') }}"
        data-csrf="{{ csrf_token() }}"></div>
    <script type="application/json" id="sos-montadoras-seed">@json($montadorasVue)</script>
    <div id="sos-montadoras-fallback" data-sos-montadoras-fallback>

    <x-list-header title="LISTAR MONTADORAS" icon="bi-building" create-route="montadoras.create"
        create-text="Nova Montadora" create-icon="bi-plus-lg" />

    @if (session('success'))
        <div class="alert alert-success" role="status">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
    @endif

    <div class="feux-montadoras-g17__intro">
        <p>Consulte, cadastre e edite as montadoras dos modelos de veículos da oficina.</p>
        <a class="btn btn-outline-primary" href="{{ route('veiculos.index') }}">
            <i class="bi bi-car-front" aria-hidden="true"></i> Ver veículos
        </a>
    </div>

    <div class="feux-montadoras-g17__filtros">
        <form method="GET" action="{{ route('montadoras.index') }}" role="search">
            <label class="form-label" for="filtro-montadora-nome">Pesquisar por nome</label>
            <div class="feux-montadoras-g17__filtros-linha">
                <input type="search" class="form-control" id="filtro-montadora-nome" name="nome"
                    value="{{ request('nome') }}" placeholder="Ex.: Chevrolet, Fiat, Toyota"
                    autocomplete="off" maxlength="255" />
                <button type="submit" class="btn btn-primary"><i class="bi bi-search" aria-hidden="true"></i> Pesquisar</button>
                <a href="{{ route('montadoras.index') }}" class="btn btn-outline-secondary">Limpar</a>
            </div>
        </form>
    </div>

    <div class="feux-montadoras-g17__resumo" role="status">
        <span><strong>{{ number_format($montadoras->total(), 0, ',', '.') }}</strong>
            {{ $montadoras->total() === 1 ? 'montadora encontrada' : 'montadoras encontradas' }}</span>
        @if (request()->filled('nome'))<small>Resultado filtrado</small>@endif
    </div>

    @if ($montadoras->isEmpty())
        <div class="alert alert-{{ request()->filled('nome') ? 'warning' : 'info' }}">
            {{ request()->filled('nome')
                ? 'Nenhuma montadora encontrada com o filtro informado.'
                : 'Nenhuma montadora cadastrada até o momento.' }}
        </div>
    @else
        {{-- Cards no celular e mesma paginacao e autorizacao do servidor. --}}
        <div class="feux-montadoras-g17__mobile d-lg-none" aria-label="Montadoras encontradas">
            @foreach ($montadoras as $montadora)
                <article class="feux-montadoras-g17__card">
                    <small>Montadora #{{ $montadora->id }}</small>
                    <h2><i class="bi bi-building" aria-hidden="true"></i> {{ $montadora->nome }}</h2>
                    <div class="feux-montadoras-g17__acoes">
                        <a class="btn btn-outline-primary" href="{{ route('montadoras.edit', $montadora->id) }}"
                            aria-label="Editar montadora {{ $montadora->nome }}">
                            <i class="bi bi-pencil-square" aria-hidden="true"></i> Editar
                        </a>
                        <form action="{{ route('montadoras.destroy', $montadora->id) }}" method="POST"
                            onsubmit="return confirm('Tem certeza que deseja excluir esta Montadora?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-outline-danger"
                                aria-label="Excluir montadora {{ $montadora->nome }}">
                                <i class="bi bi-trash3" aria-hidden="true"></i> Excluir
                            </button>
                        </form>
                    </div>
                </article>
            @endforeach
        </div>

        <div class="table-responsive feux-montadoras-g17__desktop d-none d-lg-block">
            <table class="table table-striped table-hover align-middle">
                <thead><tr>
                    <th scope="col">ID</th>
                    <th scope="col">MONTADORA</th>
                    <th scope="col" class="text-center">EDITAR</th>
                    <th scope="col" class="text-center">EXCLUIR</th>
                </tr></thead>
                <tbody>
                    @forelse ($montadoras as $montadora)
                        <tr>
                            <th scope="row">{{ $montadora->id }}</th>
                            <td><i class="bi bi-building" aria-hidden="true"></i> {{ $montadora->nome }}</td>
                            <td class="text-center">
                                <a href="{{ route('montadoras.edit', $montadora->id) }}" class="btn btn-sm btn-outline-primary"
                                    aria-label="Editar montadora {{ $montadora->nome }}">
                                    <i class="bi bi-pencil-square" aria-hidden="true"></i> Editar
                                </a>
                            </td>
                            <td class="text-center">
                                <form action="{{ route('montadoras.destroy', $montadora->id) }}" method="POST"
                                    onsubmit="return confirm('Tem certeza que deseja excluir esta Montadora?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger"
                                        aria-label="Excluir montadora {{ $montadora->nome }}">
                                        <i class="bi bi-trash3" aria-hidden="true"></i> Excluir
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4">Nenhuma montadora encontrada.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($montadoras->hasPages())
            <div class="d-flex justify-content-center mt-4">{{ $montadoras->links() }}</div>
        @endif
    @endif
    <p class="feux-montadoras-g17__aviso">
        Montadoras com veículos vinculados não podem ser excluídas. O Laravel confirma essa restrição.
    </p>
    </div>{{-- /fallback Blade: habilitado se Vue falhar --}}
    @if ($montadoras->hasPages())
        <nav id="sos-montadoras-pagination" hidden aria-label="Paginação das montadoras">
            {{ $montadoras->links() }}
        </nav>
    @endif
</div>
@endsection

@section('scripts')
    @vite('resources/js/montadoras/vue/main.js')
@endsection
