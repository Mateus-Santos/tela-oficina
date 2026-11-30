@extends('layouts.layout')

@section('content')
<section class="container cadastro feux-moderno" data-feux-produtos-g24>
    <h1>
        <i class="bi bi-gear"></i> EDITAR PRODUTO
    </h1>

    {{-- Erros --}}
    @if ($errors->any())
        <div class="alert alert-danger mensseger_error_container">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Sucesso --}}
    @if (session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    {{-- G24: mantém o seletor Livewire e o submit nativos. --}}
    <nav class="feux-prod-g24__nav" aria-label="Navegação do cadastro de produtos">
        <a href="#form-produto"><i class="bi bi-pencil-square" aria-hidden="true"></i> Ir ao formulário</a>
    </nav>
    <p class="feux-prod-g24__aviso" role="note">Confira códigos, preços, estoque, imagens e aplicações antes de salvar. Os controles Livewire e as validações Laravel permanecem os originais.</p>

    <form data-feux-form="true"
        id="form-produto"
        action="{{ route('produtos.update', $produto->id) }}"
        enctype="multipart/form-data"
        method="POST"
        class="row g-3"
    >
        @csrf
        @method('PUT')

        <livewire:produto.form-produto :produto="$produto" />

        {{-- Botão --}}
        <div class="col text-center">
            <button type="submit" class="btn btn-primary">
                Editar
            </button>
        </div>
    </form>
</section>
@endsection

@section('scripts')
    @vite(['resources/js/produto/cadProduto.js'])
@endsection
