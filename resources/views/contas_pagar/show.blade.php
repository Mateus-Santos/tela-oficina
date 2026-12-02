@extends('layouts.layout')

@section('content')

<div class="container cadastro feux-moderno sos-ds-page sos-ds-p03d sos-ds-p03d--detail sos-ds-p03d--pagaveis" data-feux-cp-g23>

    <x-list-header
        title="DETALHES DA CONTA A PAGAR"
        icon="bi-wallet2"
        eyebrow="Financeiro / Ficha financeira"
        description="Consulte parcelas, anexos e pagamentos pelos controles oficiais."
    />

    {{-- G23: acesso às seções existentes, sem replicar modais nem formulários. --}}
    <nav class="feux-cp-g23__nav sos-ds-p03d__nav" aria-label="Seções da conta a pagar">
        <a href="#feux-cp-g23-dados"><i class="bi bi-info-circle" aria-hidden="true"></i> Dados</a>
        <a href="#feux-cp-g23-parcelas"><i class="bi bi-list-ol" aria-hidden="true"></i> Parcelas</a>
        <a href="#feux-cp-g23-anexos"><i class="bi bi-paperclip" aria-hidden="true"></i> Anexos</a>
        <a href="#feux-cp-g23-pagamentos"><i class="bi bi-cash-coin" aria-hidden="true"></i> Pagamentos</a>
    </nav>
    <p class="feux-cp-g23__aviso sos-ds-p03d__guide">Valores, edição de parcelas, pagamentos e estornos seguem as permissões e validações do sistema.</p>

    <div class="d-flex justify-content-end gap-2 mb-4">

        <a
            href="{{ route('contas-pagar.index') }}"
            class="btn btn-secondary"
        >
            <i class="bi bi-arrow-left"></i>
            Voltar para contas
        </a>

        @if ($conta->status !== 'cancelada' && !$conta->estaPaga())
            <a
                href="{{ route('contas-pagar.edit', $conta) }}"
                class="btn btn-primary"
            >
                <i class="bi bi-pencil-square"></i>
                Editar conta
            </a>
        @endif

        @if (
            $conta->status !== 'cancelada'
            && (float) $conta->valor_pago <= 0
        )
            <button
                type="button"
                class="btn btn-danger"
                data-bs-toggle="modal"
                data-bs-target="#modalCancelarConta"
            >
                <i class="bi bi-x-circle"></i>
                Cancelar conta
            </button>
        @endif

    </div>

    <span id="feux-cp-g23-dados" class="feux-cp-g23__anchor" aria-hidden="true"></span>
    @include('contas_pagar.show._dados')

    <span id="feux-cp-g23-parcelas" class="feux-cp-g23__anchor" aria-hidden="true"></span>
    @include('contas_pagar.show._parcelas')

    <span id="feux-cp-g23-anexos" class="feux-cp-g23__anchor" aria-hidden="true"></span>
    @include('contas_pagar.show._anexos')

    <span id="feux-cp-g23-pagamentos" class="feux-cp-g23__anchor" aria-hidden="true"></span>
    @include('contas_pagar.show._pagamentos')

</div>

@include('contas_pagar.show._modais')

@vite('resources/js/conta-pagar.js')

@endsection
