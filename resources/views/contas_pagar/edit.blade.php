@extends('layouts.layout')

@section('content')
<div class="container cadastro feux-moderno sos-ds-page sos-ds-p03d sos-ds-p03d--form sos-ds-p03d--pagaveis" data-feux-cp-g23>
    <x-list-header
        title="EDITAR CONTA A PAGAR"
        icon="bi-pencil-square"
        eyebrow="Financeiro / Edição"
        description="Ajuste informações autorizadas sem alterar pagamentos já realizados."
    />

    @if ($errors->any())
        <div class="alert alert-danger">
            <i class="bi bi-exclamation-triangle"></i>
            <strong>Corrija os erros abaixo:</strong>
            <ul class="mb-0 mt-2">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- G23: navegação entre campos existentes; não cria inputs ou ações financeiras. --}}
    <nav class="feux-cp-g23__nav sos-ds-p03d__nav" aria-label="Seções do formulário de contas a pagar">
        <a href="#descricao"><i class="bi bi-file-text" aria-hidden="true"></i> Descrição e valor</a>
        <a href="#fornecedor_id"><i class="bi bi-truck" aria-hidden="true"></i> Fornecedor</a>
        <a href="#compras-vinculadas-resumo"><i class="bi bi-cart-check" aria-hidden="true"></i> Compras</a>
        <a href="#data_vencimento"><i class="bi bi-calendar" aria-hidden="true"></i> Vencimento</a>
        <a href="#observacoes"><i class="bi bi-pencil-square" aria-hidden="true"></i> Observações</a>
    </nav>
    <p class="feux-cp-g23__aviso sos-ds-p03d__guide">Confira vínculos, valores e vencimentos antes de salvar. As validações financeiras permanecem no sistema.</p>

    <form data-feux-form="true"
        method="POST"
        action="{{ route('contas-pagar.update', $conta) }}"
    >
        @csrf
        @method('PUT')

        @include('contas_pagar._form')
    </form>
</div>
@endsection
