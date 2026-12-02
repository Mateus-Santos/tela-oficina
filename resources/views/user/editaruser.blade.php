@extends('layouts.layout')

@section('content')
    <div class="container cadastro feux-moderno sos-ds-page sos-ds-p03e sos-ds-p03e--user sos-ds-p03e--form" data-feux-us-g27>
        <header class="list-header sos-ds-p03e__hero">
            <div class="sos-ds-heading__copy">
                <span class="sos-ds-heading__eyebrow">Administração de acesso</span>
                <h1><i class="bi bi-person-vcard" aria-hidden="true"></i> Editar usuário</h1>
                <p class="sos-ds-heading__description">Atualize os dados permitidos sem modificar perfil, senha ou status de acesso.</p>
            </div>
        </header>

        {{-- G27: atalhos para campos existentes. Sem novo formulario ou alteracao de perfil. --}}
        <nav class="feux-us-g27__nav sos-ds-p03e__nav" aria-label="Navegação do formulário de usuário">
            <a href="#nome"><i class="bi bi-person-vcard" aria-hidden="true"></i> Identificação</a>
            <a href="#telefone_1"><i class="bi bi-telephone" aria-hidden="true"></i> Contato</a>
            <a href="#data_nascimento"><i class="bi bi-calendar3" aria-hidden="true"></i> Nascimento</a>
        </nav>
        <p class="feux-us-g27__nota" role="note">O perfil de acesso é apenas informativo nesta tela; não é alterado por este formulário.</p>

        @if ($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form
            action="{{ route('users.update', $user) }}"
            method="POST"
            class="row g-3"
        >
            @csrf
            @method('PUT')

            <div class="campos sos-ds-p03e__form-body">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label
                            class="form-label"
                            for="nome"
                        >
                            Nome Completo:*
                        </label>

                        <input
                            type="text"
                            class="form-control"
                            id="nome"
                            name="nome"
                            value="{{ old('nome', $user->pessoa?->nome) }}"
                            maxlength="255"
                            required
                        >
                    </div>

                    <div class="col-md-6">
                        <label
                            class="form-label"
                            for="email"
                        >
                            E-mail:*
                        </label>

                        <input
                            type="email"
                            class="form-control"
                            id="email"
                            name="email"
                            value="{{ old('email', $user->email) }}"
                            maxlength="255"
                            required
                        >
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-3">
                        <label
                            class="form-label"
                            for="rg"
                        >
                            RG:
                        </label>

                        <input
                            type="text"
                            class="form-control"
                            id="rg"
                            name="rg"
                            value="{{ old('rg', $user->pessoa?->rg) }}"
                            maxlength="20"
                        >
                    </div>

                    <div class="col-md-3">
                        <label
                            class="form-label"
                            for="cpf"
                        >
                            CPF:
                        </label>

                        <input
                            type="text"
                            class="form-control"
                            id="cpf"
                            name="cpf"
                            value="{{ old('cpf', $user->pessoa?->cpf) }}"
                            maxlength="14"
                        >
                    </div>

                    <div class="col-md-3">
                        <label
                            class="form-label"
                            for="telefone_1"
                        >
                            Telefone Principal:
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
                            Telefone Secundário:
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

                <div class="row mb-3">
                    <div class="col-md-3">
                        <label
                            class="form-label"
                            for="data_nascimento"
                        >
                            Data de Nascimento:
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
                    </div>
                </div>

                <div class="col text-center">
                    <a
                        href="{{ route('users.index') }}"
                        class="btn btn-secondary"
                    >
                        Voltar
                    </a>

                    <button
                        type="submit"
                        class="btn btn-success"
                    >
                        Atualizar
                    </button>
                </div>
            </div>
        </form>
    </div>
@endsection

@section('scripts')
    @vite(['resources/js/cadUser.js'])
@endsection
