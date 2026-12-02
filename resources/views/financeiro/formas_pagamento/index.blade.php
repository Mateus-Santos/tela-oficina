@extends('layouts.layout')

@section('content')

<section class="container cadastro feux-moderno feux-fp-g21 sos-ds-page sos-ds-p03e sos-ds-p03e--payment sos-ds-p03e--list">

<header class="list-header sos-ds-p03e__hero">
    <div class="sos-ds-heading__copy">
        <span class="sos-ds-heading__eyebrow">Cadastros financeiros</span>
        <h1><i class="bi bi-credit-card-fill" aria-hidden="true"></i> Formas de pagamento</h1>
        <p class="sos-ds-heading__description">Gerencie as opções disponíveis nas operações financeiras, mantendo os status atuais.</p>
    </div>
    <a href="{{ route('formas-pagamento.create') }}" class="btn btn-success">
        <i class="bi bi-plus-circle" aria-hidden="true"></i> Cadastrar forma
    </a>
</header>

@if (session('success'))
    <div class="alert alert-success mensseger_error_container">
        {{ session('success') }}
    </div>
@endif

@if (session('error'))
    <div class="alert alert-danger mensseger_error_container">
        {{ session('error') }}
    </div>
@endif

@if ($errors->any())
    <div class="alert alert-danger mensseger_error_container">
        <ul class="mb-0">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<section class="feux-fp-g21__resumo sos-ds-p03e__summary" aria-label="Resultado da consulta de formas de pagamento">
    <div><strong>{{ number_format($formasPagamento->total(), 0, ',', '.') }}</strong>
        <span>{{ $formasPagamento->total() === 1 ? 'forma de pagamento cadastrada' : 'formas de pagamento cadastradas' }}</span>
    </div>
    <p class="mb-0">O status ativo/inativo influencia a seleção em operações financeiras. Confira antes de editar ou excluir.</p>
</section>


<section class="sos-ds-p03e__results" aria-labelledby="sos-ds-p03e-fp-results">
    <div class="sos-ds-p03e__section-heading">
        <div>
            <h2 id="sos-ds-p03e-fp-results">Formas cadastradas</h2>
            <p>Consulte o status e utilize as ações disponíveis em cada registro.</p>
        </div>
    </div>
<div class="table-responsive d-none d-lg-block feux-fp-g21__desktop">

    <table class="table table-striped table-hover align-middle">

        <thead>
            <tr>
                <th>ID</th>
                <th>Nome</th>
                <th>Status</th>
                <th>Cadastro</th>
                <th class="text-center">Ações</th>
            </tr>
        </thead>

        <tbody>

            @forelse ($formasPagamento as $formaPagamento)

                <tr>

                    <td>
                        {{ $formaPagamento->id }}
                    </td>

                    <td>
                        <i class="bi bi-credit-card me-1"></i>
                        {{ $formaPagamento->nome }}
                    </td>

                    <td>
                        @if ($formaPagamento->ativo)
                            <span class="badge bg-success">
                                <i class="bi bi-check-circle"></i>
                                Ativo
                            </span>
                        @else
                            <span class="badge bg-secondary">
                                <i class="bi bi-x-circle"></i>
                                Inativo
                            </span>
                        @endif
                    </td>

                    <td>
                        {{ $formaPagamento->created_at?->format('d/m/Y') }}
                    </td>

                    <td class="text-center">

                        <div class="d-flex justify-content-center gap-2">

                            <a
                                href="{{ route('formas-pagamento.edit', $formaPagamento) }}"
                                class="btn btn-sm btn-primary"
                                title="Editar"
                            >
                                <i class="bi bi-pencil-square"></i>
                            </a>

                            <form
                                action="{{ route('formas-pagamento.destroy', $formaPagamento) }}"
                                method="POST"
                                class="d-inline"
                                onsubmit="return confirm('Tem certeza que deseja excluir esta forma de pagamento?');"
                            >
                                @csrf
                                @method('DELETE')

                                <button
                                    type="submit"
                                    class="btn btn-sm btn-danger"
                                    title="Excluir"
                                >
                                    <i class="bi bi-trash"></i>
                                </button>

                            </form>

                        </div>

                    </td>

                </tr>

            @empty

                <tr>
                    <td colspan="5" class="text-center py-4">
                        <i class="bi bi-credit-card-2-front fs-3 d-block mb-2"></i>
                        Nenhuma forma de pagamento cadastrada.
                    </td>
                </tr>

            @endforelse

        </tbody>

    </table>

</div>


{{-- G21: representacao mobile dos mesmos registros, sem nova consulta ou operacao. --}}
<div class="feux-fp-g21__mobile d-lg-none" aria-label="Formas de pagamento em cartões">
    <div class="row g-3">
        @foreach ($formasPagamento as $formaPagamento)
            <div class="col-12 col-md-6">
                <article class="card feux-fp-g21__card h-100" aria-label="Forma de pagamento {{ $formaPagamento->nome }}">
                    <div class="card-body d-flex flex-column gap-3">
                        <div class="d-flex justify-content-between align-items-start gap-2">
                            <h2 class="h6 mb-0 text-break">{{ $formaPagamento->nome }}</h2>
                            @if ($formaPagamento->ativo)
                                <span class="badge text-bg-success">Ativo</span>
                            @else
                                <span class="badge text-bg-secondary">Inativo</span>
                            @endif
                        </div>
                        <dl class="feux-fp-g21__dados mb-0">
                            <div><dt>ID</dt><dd>#{{ $formaPagamento->id }}</dd></div>
                            <div><dt>Cadastrado</dt><dd>{{ $formaPagamento->created_at?->format('d/m/Y') ?: 'Não informado' }}</dd></div>
                        </dl>
                        <div class="feux-fp-g21__acoes mt-auto">
                            <a class="btn btn-outline-primary" href="{{ route('formas-pagamento.edit', $formaPagamento) }}"
                               aria-label="Editar forma de pagamento {{ $formaPagamento->nome }}">
                                <i class="bi bi-pencil-square" aria-hidden="true"></i> Editar
                            </a>
                            <form action="{{ route('formas-pagamento.destroy', $formaPagamento) }}" method="POST"
                                  onsubmit="return confirm('Tem certeza que deseja excluir esta forma de pagamento?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-outline-danger w-100"
                                        aria-label="Excluir forma de pagamento {{ $formaPagamento->nome }}">
                                    <i class="bi bi-trash" aria-hidden="true"></i> Excluir
                                </button>
                            </form>
                        </div>
                    </div>
                </article>
            </div>
        @endforeach
    </div>
</div>

</section>

@if ($formasPagamento->hasPages())
    <div class="d-flex justify-content-center mt-4">
        {{ $formasPagamento->links() }}
    </div>
@endif

</section>

@endsection
