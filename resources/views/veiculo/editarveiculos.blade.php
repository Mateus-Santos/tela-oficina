@extends('layouts.layout')

@vite(['resources/js/validateForm.js'])

@push('p04-inputmask')
<script src="https://cdn.jsdelivr.net/npm/inputmask@5.0.6/dist/inputmask.min.js"></script>
@endpush

@section('content')

<section class="container cadastro feux-moderno feux-veiculos-g16 sos-ds-page sos-ds-p03b">
    <x-list-header title="EDITAR MODELO" icon="bi-car-front"
        eyebrow="Cadastros / Modelos" description="Altere somente os dados deste modelo; veículos de clientes continuam vinculados." />
    <p class="feux-veiculos-g16__lead">Atualizando o modelo #{{ $veiculo->id }}. O vínculo com clientes não é alterado nesta tela.</p>
    @if ($errors->any())
        <div class="alert alert-danger text-start" role="alert">
            <strong>Revise os campos destacados.</strong>
            <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif
    <section class="sos-ds-panel sos-ds-panel--form" aria-label="Dados do modelo">
        <header class="sos-ds-panel__head">
            <h2 class="sos-ds-panel__title">Identificação do modelo</h2>
            <p class="sos-ds-panel__description">Os campos obrigatórios e validações permanecem inalterados.</p>
        </header>
    <form action="{{ route('veiculos.update', $veiculo->id) }}" method="POST" data-feux-veiculo-form>
        @csrf
        @method('PUT')
        @include('veiculo._form', ['veiculo' => $veiculo])
        <div class="feux-veiculos-g16__actions">
            <a href="{{ route('veiculos.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left" aria-hidden="true"></i> Cancelar</a>
            <button class="btn btn-primary" type="submit"><i class="bi bi-check-lg" aria-hidden="true"></i> Salvar alterações</button>
        </div>
    </form>
    </section>
</section>
@endsection
