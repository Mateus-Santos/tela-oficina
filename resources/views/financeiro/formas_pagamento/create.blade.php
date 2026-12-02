@extends('layouts.layout')

@section('content')

<section class="container cadastro feux-moderno feux-fp-g21 sos-ds-page sos-ds-p03e sos-ds-p03e--payment sos-ds-p03e--form">

<header class="list-header sos-ds-p03e__hero">
    <div class="sos-ds-heading__copy">
        <span class="sos-ds-heading__eyebrow">Cadastros financeiros</span>
        <h1><i class="bi bi-credit-card-fill" aria-hidden="true"></i> Cadastrar forma de pagamento</h1>
        <p class="sos-ds-heading__description">Defina o nome e o status da forma de pagamento. O Laravel continua validando os dados.</p>
    </div>
</header>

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

    <nav class="feux-fp-g21__nav sos-ds-p03e__nav" aria-label="Navegação no formulário">
        <a href="#nome"><i class="bi bi-credit-card" aria-hidden="true"></i> Nome</a>
        <a href="#ativo"><i class="bi bi-toggle-on" aria-hidden="true"></i> Status</a>
    </nav>

<div class="feux-fp-g21__toolbar sos-ds-p03e__toolbar" role="group" aria-label="Ações da forma de pagamento">
    <a class="btn btn-outline-secondary" href="{{ route('formas-pagamento.index') }}">
        <i class="bi bi-arrow-left" aria-hidden="true"></i> Voltar à lista
    </a>
    <button class="btn btn-primary" type="submit" form="feux-fp-g21-form">
        <i class="bi bi-check-lg" aria-hidden="true"></i> Cadastrar</button>
</div>

<form id="feux-fp-g21-form"
    action="{{ route('formas-pagamento.store') }}"
    method="POST"
    class="row g-3"
>
    @csrf

    <div class="campos feux-fp-g21__form-campos sos-ds-p03e__form-body">

        <div class="row mb-3">

            <div class="col-md-8">

                <label for="nome" class="form-label">
                    <i class="bi bi-credit-card"></i>
                    Nome
                </label>

                <input
                    type="text"
                    id="nome"
                    name="nome"
                    class="form-control"
                    value="{{ old('nome') }}"
                    placeholder="Ex.: Dinheiro, PIX, Cartão de Crédito..."
                    maxlength="255"
                    required
                >

            </div>

            <div class="col-md-4">

                <label for="ativo" class="form-label">
                    <i class="bi bi-toggle-on"></i>
                    Status
                </label>

                <select
                    id="ativo"
                    name="ativo"
                    class="form-select"
                >
                    <option
                        value="1"
                        {{ old('ativo', '1') == '1' ? 'selected' : '' }}
                    >
                        Ativo
                    </option>

                    <option
                        value="0"
                        {{ old('ativo') === '0' ? 'selected' : '' }}
                    >
                        Inativo
                    </option>
                </select>

            </div>

        </div>

    </div>

    <div class="col text-center">

        <a
            href="{{ route('formas-pagamento.index') }}"
            class="btn btn-secondary"
        >
            <i class="bi bi-arrow-left"></i>
            Voltar
        </a>

        <button
            type="submit"
            class="btn btn-success"
        >
            <i class="bi bi-check-circle"></i>
            Cadastrar
        </button>

    </div>

</form>


</section>

@endsection
