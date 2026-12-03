@extends('layouts.layout')

@section('content')
    <section class="container cadastro py-4 feux-pf-g29" data-feux-perfil-g29>
        <h1 class="mb-4 feux-pf-g29__titulo">
            <i class="bi bi-person-gear"></i>
            MEU PERFIL
        </h1>

        {{-- FEUX G29: atalhos visuais; uma unica operacao de atualizacao permanece no formulario original. --}}
        <nav class="feux-pf-g29__atalhos" aria-label="Navegação do meu perfil">
            <a href="#feux-pf-g29-identidade"><i class="bi bi-person" aria-hidden="true"></i> Identificação</a>
            <a href="#feux-pf-g29-contato"><i class="bi bi-telephone" aria-hidden="true"></i> Documentos e contato</a>
            <a href="#feux-pf-g29-acesso"><i class="bi bi-shield-lock" aria-hidden="true"></i> Acesso</a>
            <a href="#feux-pf-g29-salvar"><i class="bi bi-check-circle" aria-hidden="true"></i> Salvar</a>
        </nav>
        <p class="feux-pf-g29__aviso" role="note">
            <i class="bi bi-info-circle" aria-hidden="true"></i>
            Atualize seus dados de contato. O perfil de acesso não pode ser modificado nesta página.
        </p>

        @if ($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if (session('success'))
            <div class="alert alert-success">
                {{ session('success') }}
            </div>
        @endif

        {{-- P01B: Vue so substitui o formulario apos montar com sucesso; fallback nativo permanece. --}}
        <div data-feux-perfil-vue hidden></div>

        <form
            action="{{ route('perfil.update') }}"
            method="POST"
            class="row g-3 feux-pf-g29__form"
        >
            @csrf
            @method('PUT')

            <div class="campos feux-pf-g29__campos">
                <div id="feux-pf-g29-identidade" class="row mb-3 feux-pf-g29__secao">
                    <div class="col-md-6">
                        <label
                            class="form-label"
                            for="nome"
                        >
                            Nome Completo *
                        </label>

                        <input
                            type="text"
                            class="form-control"
                            id="nome"
                            name="nome"
                            value="{{ old(
                                'nome',
                                $user->pessoa?->nome
                            ) }}"
                            maxlength="255"
                            required
                        >
                    </div>

                    <div class="col-md-6">
                        <label
                            class="form-label"
                            for="email"
                        >
                            E-mail *
                        </label>

                        <input
                            type="email"
                            class="form-control"
                            id="email"
                            name="email"
                            value="{{ old(
                                'email',
                                $user->email
                            ) }}"
                            maxlength="255"
                            required
                        >
                    </div>
                </div>

                <div id="feux-pf-g29-contato" class="row mb-3 feux-pf-g29__secao">
                    <div class="col-md-3">
                        <label
                            class="form-label"
                            for="cpf"
                        >
                            CPF
                        </label>

                        <input
                            type="text"
                            class="form-control"
                            id="cpf"
                            name="cpf"
                            value="{{ old(
                                'cpf',
                                $user->pessoa?->cpf
                            ) }}"
                            maxlength="14"
                        >
                    </div>

                    <div class="col-md-3">
                        <label
                            class="form-label"
                            for="rg"
                        >
                            RG
                        </label>

                        <input
                            type="text"
                            class="form-control"
                            id="rg"
                            name="rg"
                            value="{{ old(
                                'rg',
                                $user->pessoa?->rg
                            ) }}"
                            maxlength="20"
                        >
                    </div>

                    <div class="col-md-3">
                        <label
                            class="form-label"
                            for="telefone_1"
                        >
                            Telefone Principal
                        </label>

                        <input
                            type="text"
                            class="form-control"
                            id="telefone_1"
                            name="telefone_1"
                            value="{{ old(
                                'telefone_1',
                                $user->pessoa?->telefone_1
                            ) }}"
                            maxlength="16"
                        >
                    </div>

                    <div class="col-md-3">
                        <label
                            class="form-label"
                            for="telefone_2"
                        >
                            Telefone Secundário
                        </label>

                        <input
                            type="text"
                            class="form-control"
                            id="telefone_2"
                            name="telefone_2"
                            value="{{ old(
                                'telefone_2',
                                $user->pessoa?->telefone_2
                            ) }}"
                            maxlength="16"
                        >
                    </div>
                </div>

                <div id="feux-pf-g29-acesso" class="row mb-3 feux-pf-g29__secao">
                    <div class="col-md-3">
                        <label
                            class="form-label"
                            for="data_nascimento"
                        >
                            Data de Nascimento
                        </label>

                        <input
                            type="date"
                            class="form-control"
                            id="data_nascimento"
                            name="data_nascimento"
                            value="{{ old(
                                'data_nascimento',
                                $user->pessoa?->data_nascimento
                            ) }}"
                        >
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">
                            Perfil
                        </label>

                        <input
                            type="text"
                            class="form-control"
                            value="{{ ucfirst($user->perfil) }}"
                            disabled
                        >

                        <div class="form-text">
                            O perfil de acesso não pode ser alterado nesta tela.
                        </div>
                    </div>
                </div>
            </div>

            <div id="feux-pf-g29-salvar" class="col text-center feux-pf-g29__salvar">
                <button
                    type="submit"
                    class="btn btn-success"
                >
                    <i class="bi bi-check-circle"></i>
                    Salvar Alterações
                </button>
            </div>
        </form>
    </section>
@endsection

@section('scripts')
    @vite(['resources/js/cadUser.js'])
    @vite('resources/js/perfil/vue/main.js')
@endsection
