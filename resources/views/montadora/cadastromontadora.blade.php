@extends('layouts.layout')

@vite(['resources/js/validateForm.js'])

@push('p04-inputmask')
<script src="https://cdn.jsdelivr.net/npm/inputmask@5.0.6/dist/inputmask.min.js"></script>
@endpush

@section('content')

<section class="container cadastro feux-moderno feux-montadoras-g17">
    <x-list-header title="CADASTRAR MONTADORA" icon="bi-building" />
    <p class="feux-montadoras-g17__intro-text">Cadastre uma montadora para disponibilizá-la no cadastro de modelos de veículos.</p>
    @if ($errors->any())
        <div class="alert alert-danger text-start" role="alert">
            <strong>Verifique o nome informado.</strong>
            <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif
    <form method="POST" action="{{ route('montadoras.store') }}" data-feux-montadora-form>
        @csrf
        @include('montadora._form', ['montadoraAtual' => null])
        <div class="feux-montadoras-g17__form-acoes">
            <a class="btn btn-outline-secondary" href="{{ route('montadoras.index') }}">
                <i class="bi bi-arrow-left" aria-hidden="true"></i> Voltar
            </a>
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-check-lg" aria-hidden="true"></i> Cadastrar montadora
            </button>
        </div>
    </form>
</section>

@endsection
