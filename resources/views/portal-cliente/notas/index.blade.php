@extends('layouts.layout')

@section('content')
<main class="container mt-5 py-5 feux-pn-g28" data-feux-pn-g28 style="min-height: 70vh;">

    <header class="mb-4 feux-pn-g28__cabecalho">
        <span class="small text-secondary text-uppercase fw-semibold">
            Área do cliente
        </span>
        <h1 class="h2 fw-bold mt-2">Minhas notas</h1>
        <p class="text-secondary">
            Consulte o histórico das notas vinculadas ao seu cadastro.
        </p>
    </header>

    {{-- FEUX G28: somente atalhos para a listagem autorizada do portal. --}}
    <nav class="feux-pn-g28__atalhos" aria-label="Navegação das minhas notas">
        <a href="#feux-pn-g28-filtros"><i class="bi bi-funnel" aria-hidden="true"></i> Filtrar por veículo</a>
        <a href="#feux-pn-g28-resultados"><i class="bi bi-receipt" aria-hidden="true"></i> Ver minhas notas</a>
    </nav>
    <p class="feux-pn-g28__privacidade" role="note">
        <i class="bi bi-shield-check" aria-hidden="true"></i>
        Aqui você consulta somente as notas vinculadas ao seu cadastro.
    </p>

    @if(app(\App\Services\Marketing\LiberacaoPortalCliente::class)->permitido(auth()->user(), 'solicitacoes'))
        <p><a class="btn btn-outline-primary" href="{{ route('cliente.solicitacoes.index') }}">Minhas solicitações de orçamento</a></p>
    @endif

    <div id="feux-pn-g28-filtros" class="card border-0 shadow-sm mb-4 feux-pn-g28__filtros" tabindex="-1">
        <div class="card-body">
            <form method="GET" action="{{ route('cliente.notas.index') }}" role="search">
                <label for="veiculo" class="form-label fw-semibold">
                    Filtrar por veículo
                </label>
                <div class="row g-2">
                    <div class="col-12 col-md-8">
                        <select name="veiculo" id="veiculo" class="form-select">
                            <option value="">Todos os veículos</option>
                            @foreach ($veiculos as $veiculo)
                                <option
                                    value="{{ $veiculo->id }}"
                                    @selected($veiculoSelecionado === $veiculo->id)
                                >
                                    {{ $veiculo->veiculo?->nome ?? 'Veículo' }}
                                    — {{ $veiculo->placa ?? 'Sem placa' }}
                                </option>
                            @endforeach
                        </select>
                        @error('veiculo')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-12 col-md-4 d-flex gap-2">
                        <button class="btn btn-warning flex-grow-1" type="submit">
                            Filtrar
                        </button>
                        <a class="btn btn-outline-secondary"
                           href="{{ route('cliente.notas.index') }}">
                            Limpar
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- FEUX G28: resumo da paginacao existente; nenhum acesso adicional a dados. --}}
    <section id="feux-pn-g28-resultados" class="feux-pn-g28__resumo" aria-label="Resultado da consulta" tabindex="-1">
        <div>
            <span class="feux-pn-g28__resumo-sobretitulo">Histórico de notas</span>
            <h2 class="h5 mb-1">Minhas notas encontradas</h2>
            <p class="mb-0 text-secondary small">
                @if ($veiculoSelecionado !== null)
                    Exibindo somente notas do veículo selecionado.
                @else
                    Exibindo notas de todos os seus veículos.
                @endif
            </p>
        </div>
        <strong class="feux-pn-g28__total" aria-label="Quantidade de notas encontradas">
            {{ number_format($notas->total(), 0, ',', '.') }}
            {{ $notas->total() === 1 ? 'nota' : 'notas' }}
        </strong>
    </section>

    @if ($notas->isEmpty())
        <div class="alert alert-light border feux-pn-g28__vazio" role="status">
            Nenhuma nota encontrada.
        </div>
    @else
        <div class="row g-3 mb-4 feux-pn-g28__lista">
            @foreach ($notas as $nota)
                <div class="col-12 col-md-6">
                    <article class="card border-0 shadow-sm h-100 feux-pn-g28__nota">
                        <div class="card-body feux-pn-g28__nota-conteudo">
                            <div class="d-flex justify-content-between gap-2">
                                <h2 class="h5 fw-bold">
                                    Nota #{{ str_pad((string) $nota->id, 6, '0', STR_PAD_LEFT) }}
                                </h2>
                                <span class="badge text-bg-secondary feux-pn-g28__status">
                                    {{ $nota->status ?: 'Não informado' }}
                                </span>
                            </div>

                            <p class="text-secondary small mb-2 feux-pn-g28__data">
                                {{ $nota->created_at?->format('d/m/Y') ?? 'Data não informada' }}
                            </p>

                            <p class="mb-2 feux-pn-g28__veiculo">
                                <strong>Veículo:</strong>
                                @if ($nota->veiculosCliente)
                                    {{ $nota->veiculosCliente->veiculo?->nome ?? 'Veículo' }}
                                    — {{ $nota->veiculosCliente->placa ?? 'Sem placa' }}
                                @else
                                    Não informado
                                @endif
                            </p>

                            <p class="mb-3 feux-pn-g28__valor">
                                <strong>Valor total:</strong>
                                R$ {{ number_format((float) $nota->total, 2, ',', '.') }}
                            </p>

                            <a class="btn btn-outline-primary feux-pn-g28__consulta"
                               href="{{ route('cliente.notas.show', $nota->id) }}">
                                Consultar nota
                            </a>
                        </div>
                    </article>
                </div>
            @endforeach
        </div>
        <nav class="feux-pn-g28__paginacao" aria-label="Paginação das minhas notas">
            {{ $notas->links() }}
        </nav>
    @endif
</main>
@endsection
