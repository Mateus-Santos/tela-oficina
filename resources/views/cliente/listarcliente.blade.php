@extends('layouts.layout')

@section('content')

<section class="container cadastro feux-listagem-clientes feux-moderno feux-clientes-g18 sos-ds-page sos-ds-p03b">

    <x-list-header
        title="CLIENTES"
        eyebrow="Relacionamento / Clientes"
        description="Consulte cadastros, acesse fichas e vincule veículos com as operações oficiais."
        icon="bi-people"
        create-route="clientes.create"
        create-text="Novo Cliente"
        create-icon="bi-plus-lg"
    />

    {{-- P03B: apenas agregados do paginator ja entregue pelo controller; sem consultas extras. --}}
    <section class="sos-ds-metrics" aria-label="Indicadores de clientes">
        <x-sos-ds.metric label="Clientes encontrados" :value="number_format($clientes->total(), 0, ',', '.')"
            icon="bi-people" hint="Total dos resultados consultados" />
        <x-sos-ds.metric label="Nesta página" :value="$clientes->count()"
            icon="bi-list-ul" hint="Registros apresentados agora" tone="info" />
        <x-sos-ds.metric label="Filtros ativos"
            :value="(int) request()->filled('nome') + (int) request()->filled('cpf') + (int) request()->filled('telefone')"
            icon="bi-funnel" hint="Nome, CPF e telefone" />
    </section>

    {{-- G18: indicador de consulta, sem novos filtros nem consultas ao banco. --}}
    <div class="feux-clientes-g18__resumo" role="status" aria-live="polite">
        <strong><i class="bi bi-people" aria-hidden="true"></i>
            {{ number_format($clientes->total(), 0, ',', '.') }}
            {{ $clientes->total() === 1 ? 'cliente encontrado' : 'clientes encontrados' }}
        </strong>
        <span>{{ request()->filled('nome') || request()->filled('cpf') || request()->filled('telefone')
            ? 'Resultado dos filtros aplicados.'
            : 'Consulte a ficha, edite ou vincule um veículo pelo cadastro oficial.' }}</span>
    </div>

    @if ($errors->any())

        <div class="alert alert-danger mensseger_error_container">

            <ul class="mb-0">

                @foreach ($errors->all() as $error)

                    <li>{{ $error }}</li>

                @endforeach

            </ul>

        </div>

    @endif

    @if (session('success'))

        <div class="alert alert-success">
            {{ session('success') }}
        </div>

    @endif

    @if (session('error'))

        <div class="alert alert-danger">
            {{ session('error') }}
        </div>

    @endif

    <section class="sos-ds-panel sos-ds-panel--filters" aria-label="Pesquisar clientes">
        <header class="sos-ds-panel__head">
            <h2 class="sos-ds-panel__title">Encontrar cliente</h2>
            <p class="sos-ds-panel__description">Refine a lista pelos filtros oficiais, sem alterar o cadastro.</p>
        </header>
    <x-filtros-container
        action="{{ route('clientes.index') }}"
        id="filtros-clientes"
        :collapsible="false"
    >

        <div class="row g-3 align-items-end">

            {{-- NOME --}}
            <div class="col-12 col-md-4">

                <label
                    for="nome"
                    class="form-label"
                >
                    <i class="bi bi-person"></i>
                    Nome
                </label>

                <input
                    type="text"
                    id="nome"
                    name="nome"
                    class="filtros-container__input"
                    placeholder="Nome do cliente"
                    value="{{ request('nome') }}"
                >

            </div>

            {{-- CPF --}}
            <div class="col-12 col-md-3">

                <label
                    for="cpf"
                    class="form-label"
                >
                    <i class="bi bi-person-vcard"></i>
                    CPF
                </label>

                <input
                    type="text"
                    id="cpf"
                    name="cpf"
                    class="filtros-container__input"
                    placeholder="CPF"
                    value="{{ request('cpf') }}"
                >

            </div>

            {{-- TELEFONE --}}
            <div class="col-12 col-md-3">

                <label
                    for="telefone"
                    class="form-label"
                >
                    <i class="bi bi-telephone"></i>
                    Telefone
                </label>

                <input
                    type="text"
                    id="telefone"
                    name="telefone"
                    class="filtros-container__input"
                    placeholder="Telefone"
                    value="{{ request('telefone') }}"
                >

            </div>

            {{-- AÇÕES --}}
            <div class="col-12 col-md-2">

                <div class="filtros-container__actions">

                    <button
                        type="submit"
                        class="btn btn-primary"
                        title="Aplicar filtros"
                    >
                        <i class="bi bi-search"></i>
                        Filtrar
                    </button>

                    <a
                        href="{{ route('clientes.index') }}"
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

    {{-- Tabela preservada em telas grandes, inclusive todas as colunas existentes. --}}
    <section class="sos-ds-panel sos-ds-panel--results" aria-label="Resultados de clientes">
        <header class="sos-ds-panel__head">
            <h2 class="sos-ds-panel__title">Pessoas e relacionamento</h2>
            <p class="sos-ds-panel__description">Ficha, edição e veículos estão disponíveis conforme as permissões atuais.</p>
        </header>
    <div class="table-responsive d-none d-lg-block feux-listagem-clientes__desktop">

        <table class="table table-striped table-hover align-middle">

            <thead>

                <tr>
                    <th scope="col">ID</th>
                    <th scope="col">NOME</th>
                    <th scope="col">CPF</th>
                    <th scope="col">TELEFONE</th>
                    <th scope="col">PONTOS</th>
                    <th scope="col">AÇÕES</th>
                </tr>

            </thead>

            <tbody>

                @forelse ($clientes as $cliente)

                    <tr>

                        <td>
                            {{ str_pad(
                                $cliente->id,
                                6,
                                '0',
                                STR_PAD_LEFT
                            ) }}
                        </td>

                        <td>
                            <strong>
                                {{ $cliente->pessoa?->nome
                                    ?? 'Sem nome cadastrado' }}
                            </strong>
                        </td>

                        <td>
                            {{ $cliente->pessoa?->cpf
                                ?: 'Não informado' }}
                        </td>

                        <td>

                            @if($cliente->pessoa?->telefone_1)

                                <div>
                                    <i class="bi bi-telephone me-1"></i>

                                    {{ $cliente->pessoa->telefone_1 }}
                                </div>

                            @else

                                <span class="text-body-secondary">
                                    Não informado
                                </span>

                            @endif

                        </td>

                        <td>
                            {{ $cliente->pontos ?? 0 }}
                        </td>

                        <td>

                            <div class="d-flex gap-1">

                                {{-- VISUALIZAR --}}
                                <a
                                    href="{{ route(
                                        'clientes.show',
                                        $cliente->id
                                    ) }}"
                                    class="btn btn-primary btn-sm"
                                    title="Visualizar cliente"
                                >
                                    <i class="bi bi-eye"></i>
                                </a>

                                {{-- CADASTRAR VEICULO JA ASSOCIADO AO CONTEXTO --}}
                                <a
                                    href="{{ route('veiculosclientes.create', ['cliente_id' => $cliente->id]) }}"
                                    class="btn btn-outline-primary btn-sm"
                                    title="Cadastrar veículo para este cliente"
                                    aria-label="Cadastrar veículo para {{ $cliente->pessoa?->nome ?? 'cliente sem nome' }}"
                                >
                                    <i class="bi bi-car-front" aria-hidden="true"></i>
                                </a>

                                {{-- EDITAR --}}
                                <a
                                    href="{{ route(
                                        'clientes.edit',
                                        $cliente->id
                                    ) }}"
                                    class="btn btn-warning btn-sm"
                                    title="Editar cliente"
                                >
                                    <i class="bi bi-pencil-square"></i>
                                </a>

                                {{-- EXCLUIR --}}
                                <form
                                    action="{{ route(
                                        'clientes.destroy',
                                        $cliente->id
                                    ) }}"
                                    method="POST"
                                    onsubmit="return confirm(
                                        'Tem certeza que deseja excluir este cliente?'
                                    );"
                                >

                                    @csrf
                                    @method('DELETE')

                                    <button
                                        type="submit"
                                        class="btn btn-danger btn-sm"
                                        title="Excluir cliente"
                                    >
                                        <i class="bi bi-trash3"></i>
                                    </button>

                                </form>

                            </div>

                        </td>

                    </tr>

                @empty

                    <tr>

                        <td
                            colspan="6"
                            class="text-center py-4"
                        >

                            <i class="bi bi-info-circle me-1"></i>

                            @if(
                                request()->filled('nome')
                                || request()->filled('cpf')
                                || request()->filled('telefone')
                            )

                                Nenhum cliente encontrado para os filtros informados.

                            @else

                                Nenhum cliente cadastrado.

                            @endif

                        </td>

                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

    {{-- Cards compactos para 320–991px; informação secundária permanece acessível. --}}
    <div class="feux-listagem-clientes__mobile d-lg-none" aria-label="Lista de clientes">
        @forelse ($clientes as $cliente)
            <article class="card feux-cliente-card mb-3" aria-labelledby="feux-cliente-{{ $cliente->id }}">
                <div class="card-body">
                    <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
                        <h2 class="h6 mb-0 feux-cliente-card__nome" id="feux-cliente-{{ $cliente->id }}">
                            {{ $cliente->pessoa?->nome ?? 'Sem nome cadastrado' }}
                        </h2>
                        <span class="badge bg-secondary flex-shrink-0" aria-label="Identificador do cliente">
                            #{{ str_pad($cliente->id, 6, '0', STR_PAD_LEFT) }}
                        </span>
                    </div>
                    <div class="feux-cliente-card__telefone mb-3">
                        <i class="bi bi-telephone me-1" aria-hidden="true"></i>
                        <span class="visually-hidden">Telefone:</span>
                        {{ $cliente->pessoa?->telefone_1 ?: 'Telefone não informado' }}
                    </div>
                    <div class="feux-cliente-card__acoes" aria-label="Ações para o cliente {{ $cliente->id }}">
                        <a href="{{ route('clientes.show', $cliente->id) }}"
                           class="btn btn-primary btn-sm" aria-label="Ver ficha do cliente {{ $cliente->id }}">
                            <i class="bi bi-eye" aria-hidden="true"></i> Ficha
                        </a>
                        <a href="{{ route('veiculosclientes.create', ['cliente_id' => $cliente->id]) }}"
                           class="btn btn-outline-primary btn-sm"
                           aria-label="Cadastrar veículo para o cliente {{ $cliente->id }}">
                            <i class="bi bi-car-front" aria-hidden="true"></i> Veículo
                        </a>
                        <a href="{{ route('clientes.edit', $cliente->id) }}"
                           class="btn btn-warning btn-sm" aria-label="Editar cliente {{ $cliente->id }}">
                            <i class="bi bi-pencil-square" aria-hidden="true"></i> Editar
                        </a>
                        <form action="{{ route('clientes.destroy', $cliente->id) }}" method="POST"
                              onsubmit="return confirm('Tem certeza que deseja excluir este cliente?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger btn-sm"
                                    aria-label="Excluir cliente {{ $cliente->id }}">
                                <i class="bi bi-trash3" aria-hidden="true"></i> Excluir
                            </button>
                        </form>
                    </div>
                    <details class="feux-cliente-card__detalhes mt-3">
                        <summary>Outras informações</summary>
                        <dl class="row g-1 small mt-2 mb-0">
                            <dt class="col-5">CPF</dt>
                            <dd class="col-7">{{ $cliente->pessoa?->cpf ?: 'Não informado' }}</dd>
                            <dt class="col-5">Pontos</dt>
                            <dd class="col-7">{{ $cliente->pontos ?? 0 }}</dd>
                        </dl>
                    </details>
                </div>
            </article>
        @empty
            <div class="alert alert-info">
                @if(request()->filled('nome') || request()->filled('cpf') || request()->filled('telefone'))
                    Nenhum cliente encontrado para os filtros informados.
                @else
                    Nenhum cliente cadastrado.
                @endif
            </div>
        @endforelse
    </div>

    @if($clientes->hasPages())

        <nav class="feux-listagem-clientes__paginacao d-flex justify-content-center mt-4" aria-label="Paginação de clientes">
            {{ $clientes->links() }}
        </nav>

    @endif
    </section>

</section>

@endsection
