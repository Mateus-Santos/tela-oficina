@extends('layouts.layout')

@vite(['resources/js/validateForm.js'])

@push('p04-inputmask')
<script src="https://cdn.jsdelivr.net/npm/inputmask@5.0.6/dist/inputmask.min.js"></script>
@endpush

@section('content')

<section class="container cadastro feux-moderno feux-veiculos-g16">
    <x-list-header title="EDITAR VEÍCULO" icon="bi-pencil-square" />
    <p class="feux-veiculos-g16__lead">Atualizando o modelo #{{ $veiculo->id }}. O vínculo com clientes não é alterado nesta tela.</p>
    @if ($errors->any())
        <div class="alert alert-danger text-start" role="alert">
            <strong>Revise os campos destacados.</strong>
            <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif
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
@endsection
