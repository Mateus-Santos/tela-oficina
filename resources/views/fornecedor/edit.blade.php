@extends('layouts.layout')

@section('content')

<div class="container cadastro feux-moderno feux-forn-g20">

    <x-list-header
        title="EDITAR FORNECEDOR"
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
    </form>

</div>

@endsection
