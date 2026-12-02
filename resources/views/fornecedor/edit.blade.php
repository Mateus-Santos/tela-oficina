@extends('layouts.layout')

@section('content')

<div class="container cadastro feux-moderno feux-forn-g20 sos-ds-page">

    <x-list-header
        title="EDITAR FORNECEDOR"
        eyebrow="Cadastros / Fornecedores"
        description="Atualize os dados do fornecedor sem alterar seus vínculos existentes."
        icon="bi-pencil-square"
    />

    @if ($errors->any())
        <div class="alert alert-danger">
            <i class="bi bi-exclamation-triangle"></i>
            <strong>Verifique os dados informados:</strong>

            <ul class="mb-0 mt-2">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form data-feux-form="true"
        method="POST"
        action="{{ route('fornecedores.update', $fornecedor) }}"
    >
        @csrf
        @method('PUT')

        <section class="sos-ds-panel sos-ds-panel--form" aria-label="Dados comerciais do fornecedor">
            <header class="sos-ds-panel__head">
                <h2 class="sos-ds-panel__title">Dados e contato</h2>
                <p class="sos-ds-panel__description">Os dados são enviados pelo formulário Laravel original, com proteção CSRF.</p>
            </header>
        {{-- G20: ações no topo mantêm o mesmo formulário Laravel. --}}
        <div class="feux-forn-g20__toolbar" aria-label="Ações do fornecedor">
            <nav class="feux-forn-g20__nav" aria-label="Campos do fornecedor">
                <a href="#nome"><i class="bi bi-building" aria-hidden="true"></i> Nome</a>
                <a href="#cnpj"><i class="bi bi-card-text" aria-hidden="true"></i> CNPJ</a>
                <a href="#telefone"><i class="bi bi-telephone" aria-hidden="true"></i> Contato</a>
            </nav>
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-check-lg" aria-hidden="true"></i> Salvar alterações
            </button>
        </div>

        @include('fornecedor._form')
        </section>
    </form>

</div>

@endsection
