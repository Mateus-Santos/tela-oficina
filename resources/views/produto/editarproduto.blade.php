@extends('layouts.layout')

@section('content')
<section class="container cadastro feux-moderno sos-ds-page sos-ds-p03c sos-ds-p03c--form" data-feux-produtos-g24>
    <x-list-header title="EDITAR PRODUTO" eyebrow="Catálogo / Edição" description="Revise dados, preços e aplicações. A atualização mantém os validadores e vínculos existentes." icon="bi-pencil-square" create-route="produtos.index" create-text="Voltar ao catálogo" create-icon="bi-arrow-left" />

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

    <section class="sos-ds-panel sos-ds-panel--form" aria-label="Editar dados do produto">
        <header class="sos-ds-panel__head"><h2 class="sos-ds-panel__title">Dados cadastrais</h2><p class="sos-ds-panel__description">A submissão PUT permanece no formulário Laravel original.</p></header>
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
</section>
@endsection

@section('scripts')
    @vite(['resources/js/produto/cadProduto.js'])
@endsection
