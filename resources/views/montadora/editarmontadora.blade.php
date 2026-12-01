@extends('layouts.layout')

@vite(['resources/js/validateForm.js'])

@push('p04-inputmask')
<script src="https://cdn.jsdelivr.net/npm/inputmask@5.0.6/dist/inputmask.min.js"></script>
@endpush

@section('content')

<section class="container cadastro feux-moderno feux-montadoras-g17">
    {-- VUE-P01A: componente Vue funcional com formulario nativo; Blade permanece como fallback. --}
    <div id="sos-montadoras-vue" class="sos-montadoras-vue"
        data-page="edit"
        data-action="{{ route('montadoras.update', $montadora->id) }}"
        data-index-url="{{ route('montadoras.index') }}"
        data-nome="{{ old('nome', $montadora->nome) }}"
        data-csrf="{{ csrf_token() }}"></div>
    <script type="application/json" id="sos-montadoras-errors">@json($errors->all())</script>
    <div id="sos-montadoras-fallback" data-sos-montadoras-fallback>

    <x-list-header title="EDITAR MONTADORA" icon="bi-pencil-square" />
    <p class="feux-montadoras-g17__intro-text">Atualizando a montadora #{{ $montadora->id }}. Nomes duplicados são rejeitados pelo Laravel.</p>
    @if ($errors->any())
        <div class="alert alert-danger text-start" role="alert">
            <strong>Verifique o nome informado.</strong>
            <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif
    <form method="POST" action="{{ route('montadoras.update', $montadora->id) }}" data-feux-montadora-form>
        @csrf
        @method('PUT')
        @include('montadora._form', ['montadoraAtual' => $montadora])
        <div class="feux-montadoras-g17__form-acoes">
            <a class="btn btn-outline-secondary" href="{{ route('montadoras.index') }}">
                <i class="bi bi-arrow-left" aria-hidden="true"></i> Voltar
            </a>
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-check-lg" aria-hidden="true"></i> Salvar alterações
            </button>
        </div>
    </form>
    </div>{{-- /fallback Blade; nao exibir apos a montagem Vue --}}
</section>

@endsection

@section('scripts')
    @vite('resources/js/montadoras/vue/main.js')
@endsection
