@extends('layouts.layout')

@vite(['resources/js/validateForm.js'])

@push('p04-inputmask')
<script src="https://cdn.jsdelivr.net/npm/inputmask@5.0.6/dist/inputmask.min.js"></script>
@endpush

@section('content')

<section class="container cadastro feux-moderno feux-veiculos-g16">
    <x-list-header title="CADASTRAR VEÍCULO" icon="bi-car-front" />
    <p class="feux-veiculos-g16__lead">Cadastre o modelo e selecione sua montadora.</p>
    @if ($errors->any())
        <div class="alert alert-danger text-start" role="alert">
            <strong>Revise os campos destacados.</strong>
            <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif
    <form action="{{ route('veiculos.store') }}" method="POST" data-feux-veiculo-form>
        @csrf
        @include('veiculo._form', ['veiculo' => null])
        <div class="feux-veiculos-g16__actions">
            <a href="{{ route('veiculos.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left" aria-hidden="true"></i> Cancelar</a>
            <button class="btn btn-primary" type="submit"><i class="bi bi-check-lg" aria-hidden="true"></i> Cadastrar veículo</button>
        </div>
    </form>
</section>

@endsection
