@extends('layouts.layout')

@section('content')

<section class="container cadastro feux-moderno sos-ds-page sos-ds-p03c sos-ds-p03c--form" data-feux-produtos-g24>

    <div class="sos-ds-product-hero__frame">
        <span class="sos-ds-heading__eyebrow">Catálogo / Cadastro</span>
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <h1 class="mb-1"><i class="bi bi-box-seam" aria-hidden="true"></i> NOVO PRODUTO</h1>
                <p class="sos-ds-heading__description mb-0">Cadastre a peça, confira os vínculos e revise os dados antes de salvar.</p>
            </div>
            <a href="{{ route('produtos.index') }}" class="btn btn-secondary"><i class="bi bi-arrow-left" aria-hidden="true"></i> Voltar ao catálogo</a>
        </div>
    </div>

    {{-- Erros --}}
    @if($errors->any())
        <div class="alert alert-danger mensseger_error_container">
            <div class="fw-semibold mb-2">
                <i class="bi bi-exclamation-triangle me-1"></i>
                Verifique os campos abaixo:
            </div>

            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Sucesso --}}
    @if(session('success'))
        <div class="alert alert-success">
            <i class="bi bi-check-circle me-1"></i>
            {{ session('success') }}
        </div>
    @endif

    {{-- G24: mantém o seletor Livewire e o submit nativos. --}}
    <nav class="feux-prod-g24__nav" aria-label="Navegação do cadastro de produtos">
        <a href="#form-produto"><i class="bi bi-pencil-square" aria-hidden="true"></i> Ir ao formulário</a>
    </nav>
    <p class="feux-prod-g24__aviso" role="note">Confira códigos, preços, estoque, imagens e aplicações antes de salvar. Os controles Livewire e as validações Laravel permanecem os originais.</p>

    <section class="sos-ds-panel sos-ds-panel--form" aria-label="Dados do novo produto">
        <header class="sos-ds-panel__head"><h2 class="sos-ds-panel__title">Dados e aplicações</h2><p class="sos-ds-panel__description">O formulário Livewire original continua responsável pelos campos.</p></header>
    <form data-feux-form="true"
        id="form-produto"
        action="{{ route('produtos.store') }}"
        method="POST"
        enctype="multipart/form-data"
    >
        @csrf

        <livewire:produto.form-produto />

        <div class="d-flex justify-content-end gap-2 mt-4">
            <a
                href="{{ route('produtos.index') }}"
                class="btn btn-secondary"
            >
                <i class="bi bi-x-lg"></i>
                Cancelar
            </a>

            <button
                type="submit"
                class="btn btn-success"
            >
                <i class="bi bi-check-lg"></i>
                Cadastrar Produto
            </button>
        </div>
    </form>
    </section>

</section>

@endsection

@section('scripts')
    @vite(['resources/js/produto/cadProduto.js'])
@endsection
