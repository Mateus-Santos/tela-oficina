@extends('layouts.layout')

@section('content')

<div class="container cadastro feux-moderno feux-forn-g20 sos-ds-page">

    <x-list-header
        title="LISTAR FORNECEDORES"
        eyebrow="Cadastros / Fornecedores"
        description="Localize parceiros comerciais, acompanhe vínculos e acesse as ações disponíveis."
        icon="bi-building"
        create-route="fornecedores.create"
        create-text="Novo Fornecedor"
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

    {{-- P03A: resumo visual reutilizavel, usando apenas o paginator ja carregado. --}}
    <section class="sos-ds-metrics" aria-label="Indicadores da página de fornecedores">
        <x-sos-ds.metric label="Fornecedores encontrados"
            :value="number_format($fornecedores->total(), 0, ',', '.')"
            icon="bi-buildings" hint="Total após os filtros GET" />
        <x-sos-ds.metric label="Exibidos nesta página"
            :value="$fornecedores->count()" icon="bi-list-ul"
            hint="Registros da página atual" tone="info" />
        <x-sos-ds.metric label="Filtros ativos"
            :value="(int) request()->filled('nome') + (int) request()->filled('cnpj')"
            icon="bi-funnel" hint="Nome e CNPJ" />
    </section>

    <section class="sos-ds-panel sos-ds-panel--filters" aria-label="Pesquisar fornecedores">
        <header class="sos-ds-panel__head">
            <h2 class="sos-ds-panel__title">Encontrar fornecedor</h2>
            <p class="sos-ds-panel__description">Filtre pelo nome ou CNPJ. A pesquisa mantém a paginação oficial.</p>
        </header>
    <x-filtros-container
        action="{{ route('fornecedores.index') }}"
        id="filtros-fornecedores"
        :collapsible="false"
    >
        <div class="row g-3 align-items-end">
            <div class="col-12 col-md-5">
                <label for="nome" class="form-label">
                    <i class="bi bi-building"></i>
                    Fornecedor
                </label>
                <input
                    type="text"
                    name="nome"
                    id="nome"
                    class="filtros-container__input"
                    value="{{ request('nome') }}"
                    placeholder="Nome do fornecedor"
                >
            </div>

            <div class="col-12 col-md-5">
                <label for="cnpj" class="form-label">
                    <i class="bi bi-card-text"></i>
                    CNPJ
                </label>
                <input
                    type="text"
                    name="cnpj"
                    id="cnpj"
                    class="filtros-container__input"
                    value="{{ request('cnpj') }}"
                    placeholder="CNPJ do fornecedor"
                >
            </div>

            <div class="col-12 col-md-2">
                <div class="filtros-container__actions">
                    <button
                        type="submit"
                        class="btn btn-primary"
                        title="Filtrar fornecedores"
                    >
                        <i class="bi bi-search"></i>
                        Filtrar
                    </button>

                    <a
                        href="{{ route('fornecedores.index') }}"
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
        $possuiFiltros = request()->filled('nome') || request()->filled('cnpj');
    @endphp

    @if ($fornecedores->isEmpty())
        <div class="alert alert-{{ $possuiFiltros ? 'warning' : 'info' }}">
            <i class="bi {{ $possuiFiltros ? 'bi-exclamation-triangle' : 'bi-info-circle' }}"></i>
            {{ $possuiFiltros
                ? 'Nenhum fornecedor encontrado com os filtros informados.'
                : 'Nenhum fornecedor cadastrado.' }}
        </div>
    @endif

    @if ($fornecedores->isNotEmpty())
        <section class="sos-ds-panel sos-ds-panel--results" aria-label="Resultados de fornecedores">
            <header class="sos-ds-panel__head">
                <h2 class="sos-ds-panel__title">Fornecedores encontrados</h2>
                <p class="sos-ds-panel__description">Consulte a ficha ou edite os dados. Exclusões com compras vinculadas permanecem bloqueadas.</p>
            </header>
        <div class="table-responsive d-none d-lg-block feux-forn-g20__desktop">
            <table class="table table-striped table-hover align-middle">
                <thead>
                    <tr>
                        <th scope="col">ID</th>
                        <th scope="col">FORNECEDOR</th>
                        <th scope="col">CNPJ</th>
                        <th scope="col">TELEFONE</th>
                        <th scope="col">E-MAIL</th>
                        <th scope="col">PRODUTOS</th>
                        <th scope="col">COMPRAS</th>
                        <th scope="col">AÇÕES</th>
                    </tr>
                </thead>

                <tbody>
                    @foreach ($fornecedores as $fornecedor)
                        <tr>
                            <td>{{ $fornecedor->id }}</td>

                            <td>
                                <strong>{{ $fornecedor->nome }}</strong>
                            </td>

                            <td>
                                {{ $fornecedor->cnpj ?: 'Não informado' }}
                            </td>

                            <td>
                                @if ($fornecedor->telefone)
                                    <i class="bi bi-telephone"></i>
                                    {{ $fornecedor->telefone }}
                                @else
                                    <span class="text-muted">
                                        <i class="bi bi-dash-circle"></i>
                                        Não informado
                                    </span>
                                @endif
                            </td>

                            <td>
                                @if ($fornecedor->email)
                                    <i class="bi bi-envelope"></i>
                                    {{ $fornecedor->email }}
                                @else
                                    <span class="text-muted">
                                        <i class="bi bi-dash-circle"></i>
                                        Não informado
                                    </span>
                                @endif
                            </td>

                            <td>
                                @if ($fornecedor->produtos_count > 0)
                                    <span class="badge bg-primary">
                                        <i class="bi bi-box-seam"></i>
                                        {{ $fornecedor->produtos_count }}
                                    </span>
                                @else
                                    <span class="text-muted">
                                        <i class="bi bi-dash-circle"></i>
                                        Nenhum
                                    </span>
                                @endif
                            </td>

                            <td>
                                @if ($fornecedor->compras_count > 0)
                                    <span class="badge bg-success">
                                        <i class="bi bi-cart-check"></i>
                                        {{ $fornecedor->compras_count }}
                                    </span>
                                @else
                                    <span class="text-muted">
                                        <i class="bi bi-dash-circle"></i>
                                        Nenhuma
                                    </span>
                                @endif
                            </td>

                            <td>
                                <div class="d-flex gap-1">
                                    <a
                                        href="{{ route('fornecedores.show', $fornecedor) }}"
                                        class="btn btn-success btn-sm"
                                        title="Visualizar fornecedor"
                                    >
                                        <i class="bi bi-eye"></i>
                                    </a>

                                    <a
                                        href="{{ route('fornecedores.edit', $fornecedor) }}"
                                        class="btn btn-primary btn-sm"
                                        title="Editar fornecedor"
                                    >
                                        <i class="bi bi-pencil"></i>
                                    </a>

                                    @if ($fornecedor->compras_count == 0)
                                        <form
                                            action="{{ route('fornecedores.destroy', $fornecedor) }}"
                                            method="POST"
                                            onsubmit="return confirm('Tem certeza que deseja excluir este fornecedor?');"
                                        >
                                            @csrf
                                            @method('DELETE')

                                            <button
                                                type="submit"
                                                class="btn btn-danger btn-sm"
                                                title="Excluir fornecedor"
                                            >
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    @else
                                        <button
                                            type="button"
                                            class="btn btn-secondary btn-sm"
                                            disabled
                                            title="Não é possível excluir: existem compras vinculadas"
                                        >
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- G20: cards adicionais no mobile, tabela original exclusiva do desktop. --}}
        <section class="feux-forn-g20__mobile d-lg-none" aria-label="Fornecedores em cartões">
            <div class="row g-3">
                @foreach ($fornecedores as $fornecedor)
                    <div class="col-12 col-md-6">
                        <article class="card feux-forn-g20__card h-100" aria-label="Fornecedor {{ $fornecedor->nome }}">
                            <div class="card-body d-flex flex-column gap-3">
                                <div class="d-flex justify-content-between align-items-start gap-2">
                                    <div class="min-w-0">
                                        <h2 class="h6 mb-1 text-break">{{ $fornecedor->nome }}</h2>
                                        <p class="small text-body-secondary mb-0">CNPJ: {{ $fornecedor->cnpj ?: 'Não informado' }}</p>
                                    </div>
                                    <span class="badge text-bg-secondary">#{{ $fornecedor->id }}</span>
                                </div>
                                <dl class="feux-forn-g20__dados mb-0">
                                    <div><dt>Telefone</dt><dd class="text-break">{{ $fornecedor->telefone ?: 'Não informado' }}</dd></div>
                                    <div><dt>E-mail</dt><dd class="text-break">{{ $fornecedor->email ?: 'Não informado' }}</dd></div>
                                    <div><dt>Produtos</dt><dd>{{ $fornecedor->produtos_count }}</dd></div>
                                    <div><dt>Compras</dt><dd>{{ $fornecedor->compras_count }}</dd></div>
                                </dl>
                                <div class="feux-forn-g20__acoes mt-auto">
                                    <a class="btn btn-outline-primary" href="{{ route('fornecedores.show', $fornecedor) }}"
                                       aria-label="Abrir ficha de {{ $fornecedor->nome }}">
                                        <i class="bi bi-eye" aria-hidden="true"></i> Ficha
                                    </a>
                                    <a class="btn btn-outline-primary" href="{{ route('fornecedores.edit', $fornecedor) }}"
                                       aria-label="Editar fornecedor {{ $fornecedor->nome }}">
                                        <i class="bi bi-pencil-square" aria-hidden="true"></i> Editar
                                    </a>
                                    @if ($fornecedor->compras_count == 0)
                                        <form action="{{ route('fornecedores.destroy', $fornecedor) }}" method="POST"
                                              onsubmit="return confirm('Tem certeza que deseja excluir este fornecedor?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-outline-danger w-100"
                                                    aria-label="Excluir fornecedor {{ $fornecedor->nome }}">
                                                <i class="bi bi-trash" aria-hidden="true"></i> Excluir
                                            </button>
                                        </form>
                                    @else
                                        <span class="feux-forn-g20__bloqueado" role="status">
                                            <i class="bi bi-lock" aria-hidden="true"></i> Exclusão bloqueada: compras vinculadas
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </article>
                    </div>
                @endforeach
            </div>
        </section>

        @if ($fornecedores->hasPages())
            <div class="d-flex justify-content-center mt-4">
                {{ $fornecedores->links() }}
            </div>
        @endif
        </section>
    @endif

</div>

@endsection
