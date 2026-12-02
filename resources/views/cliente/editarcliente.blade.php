@extends('layouts.layout')

@section('content')

<section class="container cadastro py-4 feux-moderno feux-clientes-g18 sos-ds-page sos-ds-p03b">

    <x-list-header title="EDITAR CLIENTE" icon="bi-person-gear"
        eyebrow="Relacionamento / Clientes" description="Atualize os dados autorizados sem modificar veículos ou histórico financeiro." />
    <div class="sos-ds-flow-guide" role="note">
        <i class="bi bi-shield-check" aria-hidden="true"></i>
        <p>Revise os dados pessoais e confirme a atualização. Os campos mantêm a validação original.</p>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger mensseger_error_container" role="alert" tabindex="-1">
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

    <form data-feux-form="true"
        action="{{ route('clientes.update', $cliente->id) }}"
        method="POST"
        class="row g-3"
    >
        @csrf
        @method('PUT')

        <div class="feux-clientes-g18__formtop col-12" role="group" aria-label="Ações da edição de cliente">
            <div>
                <strong>Atualizar dados do cliente</strong>
                <small>As alterações só são gravadas após a confirmação e o envio.</small>
            </div>
            <div class="feux-clientes-g18__formtop-actions">
                <a href="{{ route('clientes.show', $cliente->id) }}" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left" aria-hidden="true"></i> Voltar à ficha
                </a>
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-check-circle" aria-hidden="true"></i> Salvar alterações
                </button>
            </div>
        </div>
        <nav class="feux-clientes-g18__nav col-12" aria-label="Seções da edição">
            <a href="#feux-cliente-dados">Dados pessoais</a>
            <a href="#feux-cliente-confirmacao">Confirmação</a>
        </nav>

        <div id="feux-cliente-dados" class="campos">

            <div class="row mb-3">

                <div class="col-md-6">
                    <label
                        class="form-label"
                        for="nome"
                    >
                        <i class="bi bi-person"></i>
                        Nome Completo *
                    </label>

                    <input
                        type="text"
                        class="form-control"
                        id="nome"
                        name="nome"
                        value="{{ old('nome', $cliente->pessoa?->nome) }}"
                        placeholder="Digite o nome completo"
                        maxlength="255"
                        required
                        autocomplete="name"
                    >
                </div>

                <div class="col-md-6">

                    @if ($usuario)

                        <label
                            class="form-label"
                            for="email"
                        >
                            <i class="bi bi-envelope"></i>
                            E-mail de acesso *
                        </label>

                        <input
                            type="email"
                            class="form-control"
                            id="email"
                            name="email"
                            value="{{ old('email', $usuario->email) }}"
                            placeholder="email@dominio.com"
                            maxlength="255"
                            required
                            autocomplete="email"
                        >

                        <div class="form-text">
                            Este e-mail pertence à conta de acesso vinculada ao cliente.
                        </div>

                    @else

                        <label class="form-label">
                            <i class="bi bi-envelope"></i>
                            E-mail
                        </label>

                        <div class="form-control bg-light text-muted">
                            Cliente sem usuário de acesso
                        </div>

                        <div class="form-text">
                            O sistema armazena e-mail apenas para usuários de acesso.
                        </div>

                    @endif

                </div>

            </div>

            <div class="row mb-3">

                <div class="col-md-6">
                    <label
                        class="form-label"
                        for="telefone_1"
                    >
                        <i class="bi bi-telephone"></i>
                        Telefone Principal
                    </label>

                    <input
                        type="text"
                        class="form-control"
                        id="telefone_1"
                        name="telefone_1"
                        value="{{ old('telefone_1', $cliente->pessoa?->telefone_1) }}"
                        placeholder="(00) 00000-0000"
                        maxlength="15"
                        autocomplete="tel"
                        inputmode="tel"
                    >
                </div>

                <div class="col-md-6">
                    <label
                        class="form-label"
                        for="telefone_2"
                    >
                        <i class="bi bi-telephone-plus"></i>
                        Telefone Secundário
                    </label>

                    <input
                        type="text"
                        class="form-control"
                        id="telefone_2"
                        name="telefone_2"
                        value="{{ old('telefone_2', $cliente->pessoa?->telefone_2) }}"
                        placeholder="(00) 00000-0000"
                        maxlength="15"
                        autocomplete="off"
                        inputmode="tel"
                    >
                </div>

            </div>

            <div class="row mb-3">

                <div class="col-md-6">
                    <label
                        class="form-label"
                        for="cpf"
                    >
                        <i class="bi bi-person-vcard"></i>
                        CPF
                    </label>

                    <input
                        type="text"
                        class="form-control"
                        id="cpf"
                        name="cpf"
                        value="{{ old('cpf', $cliente->pessoa?->cpf) }}"
                        placeholder="000.000.000-00"
                        maxlength="14"
                        autocomplete="off"
                        inputmode="numeric"
                    >
                </div>

                <div class="col-md-6">
                    <label
                        class="form-label"
                        for="rg"
                    >
                        <i class="bi bi-card-text"></i>
                        RG
                    </label>

                    <input
                        type="text"
                        class="form-control"
                        id="rg"
                        name="rg"
                        value="{{ old('rg', $cliente->pessoa?->rg) }}"
                        placeholder="00.000.000-0"
                        maxlength="20"
                        autocomplete="off"
                    >
                </div>

            </div>

            <div class="row mb-3">

                <div class="col-md-6">
                    <label
                        class="form-label"
                        for="data_nascimento"
                    >
                        <i class="bi bi-calendar-event"></i>
                        Data de Nascimento
                    </label>

                    <input
                        type="date"
                        class="form-control"
                        id="data_nascimento"
                        name="data_nascimento"
                        value="{{ old('data_nascimento', $cliente->pessoa?->data_nascimento) }}"
                    >
                </div>

                <div class="col-md-6">
                    <label
                        class="form-label"
                        for="pontos"
                    >
                        <i class="bi bi-star"></i>
                        Pontos
                    </label>

                    <input
                        type="number"
                        class="form-control"
                        id="pontos"
                        name="pontos"
                        value="{{ old('pontos', $cliente->pontos ?? 0) }}"
                        min="0"
                        inputmode="numeric"
                    >
                </div>

            </div>

            <div id="feux-cliente-confirmacao" class="row mb-3">

                <div class="col">
                    <input
                        type="checkbox"
                        class="form-check-input"
                        id="confirmation"
                        required
                    >

                    <label
                        for="confirmation"
                        class="form-check-label"
                    >
                        Confirmo que as informações fornecidas são verdadeiras.
                    </label>
                </div>

            </div>

        </div>

        <div class="col text-center">

            <a
                href="{{ route('clientes.show', $cliente->id) }}"
                class="btn btn-secondary"
            >
                <i class="bi bi-arrow-left"></i>
                Voltar
            </a>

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
@endsection
