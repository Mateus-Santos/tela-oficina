@extends('layouts.layout')

@vite(['resources/js/validateForm.js'])

@push('p04-inputmask')
<script src="https://cdn.jsdelivr.net/npm/inputmask@5.0.6/dist/inputmask.min.js"></script>
@endpush

@section('content')

<section class="container cadastro feux-moderno feux-vc-g19 sos-ds-page sos-ds-p03b">

    <x-list-header title="EDITAR VEÍCULO VINCULADO" icon="bi-car-front"
        eyebrow="Relacionamento / Frota" description="Atualize responsáveis, modelo e identificação sem perder as relações existentes." />
    <div class="sos-ds-flow-guide" role="note">
        <i class="bi bi-shield-check" aria-hidden="true"></i>
        <p>Os responsáveis e modelos são selecionados nos controles oficiais. A gravação ocorre somente ao enviar o formulário.</p>
    </div>

    <section class="sos-ds-panel sos-ds-panel--form" aria-label="Dados do veículo vinculado">
    <form data-feux-form="true"
        action="{{ route(
            'veiculosclientes.update',
            $veiculoscliente->id
        ) }}"
        method="POST"
    >

        @csrf
        @method('PATCH')

        {{-- G19: atalhos do mesmo formulario, sem alterar o POST/PATCH oficial. --}}
        <div class="feux-vc-g19__toolbar" aria-label="Navegação pelo formulário">
            <nav class="feux-vc-g19__nav" aria-label="Seções do veículo">
                <a href="#feux-vc-g19-responsaveis"><i class="bi bi-people" aria-hidden="true"></i> Responsáveis</a>
                <a href="#feux-vc-g19-modelo"><i class="bi bi-car-front" aria-hidden="true"></i> Modelo</a>
                <a href="#feux-vc-g19-dados"><i class="bi bi-card-text" aria-hidden="true"></i> Placa e dados</a>
            </nav>
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-check-lg" aria-hidden="true"></i> Salvar alterações
            </button>
        </div>

        @include('veiculosclientes._form')

        <div class="text-center mt-4">

            <button
                type="submit"
                class="btn btn-info"
            >
                <i class="bi bi-pencil-square me-1"></i>
                Salvar alterações
            </button>

            <a href="{{ route('veiculosclientes.index') }}" class="btn btn-outline-secondary ms-2">
                <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>
                Voltar aos veículos
            </a>

        </div>

    </form>
    </section>

</section>

@endsection
