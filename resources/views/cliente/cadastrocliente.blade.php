@extends('layouts.layout')

@section('content')

<section class="container cadastro py-4 feux-moderno feux-clientes-g18 sos-ds-page sos-ds-p03b">
    <x-list-header title="CADASTRAR CLIENTE" icon="bi-person-plus"
        eyebrow="Relacionamento / Clientes" description="Dados pessoais, vínculo com pessoa existente e fidelidade em uma jornada clara." />
    <div class="sos-ds-flow-guide" role="note">
        <i class="bi bi-info-circle" aria-hidden="true"></i>
        <p>Selecione uma pessoa existente ou informe os dados de uma nova pessoa. Revise a confirmação antes de salvar.</p>
    </div>

    {{-- Exibição de erros de validação --}}
    @if ($errors->any())
        <div class="alert alert-danger mb-4" role="alert" tabindex="-1">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form data-feux-form="true" action="{{ route('clientes.store') }}" method="POST">
        @csrf

        <div class="feux-clientes-g18__formtop" role="group" aria-label="Ações do cadastro de cliente">
            <div>
                <strong>Cadastro de cliente</strong>
                <small>Preencha os dados e confirme as informações para salvar.</small>
            </div>
            <div class="feux-clientes-g18__formtop-actions">
                <a href="{{ route('clientes.index') }}" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left" aria-hidden="true"></i> Voltar
                </a>
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-check-circle" aria-hidden="true"></i> Cadastrar cliente
                </button>
            </div>
        </div>
        <nav class="feux-clientes-g18__nav" aria-label="Seções do cadastro">
            @if(isset($pessoasSemCliente) && $pessoasSemCliente->count() > 0)
                <a href="#feux-cliente-pessoa">Pessoa existente</a>
            @endif
            <a href="#feux-cliente-dados">Dados pessoais</a>
            <a href="#feux-cliente-fidelidade">Fidelidade</a>
            <a href="#feux-cliente-confirmacao">Confirmação</a>
        </nav>

        @if(isset($pessoasSemCliente) && $pessoasSemCliente->count() > 0)
            <div id="feux-cliente-pessoa" class="card mb-4 border-info">
                <div class="card-header bg-info text-black fw-bold">
                    Opção A: Transformar uma Pessoa já cadastrada em Cliente
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-12">
                            <label for="pessoa_id" class="form-label">Selecione uma Pessoa cadastrada:</label>
                            <select name="pessoa_id" id="pessoa_id" class="form-select" aria-describedby="cliente-pessoa-existente-ajuda">
                                <option value="">-- Ou preencha os dados de uma NOVA PESSOA abaixo --</option>
                                @foreach($pessoasSemCliente as $pessoa)
                                    <option value="{{ $pessoa->id }}" {{ old('pessoa_id') == $pessoa->id ? 'selected' : '' }}>
                                        {{ $pessoa->nome }} (CPF: {{ $pessoa->cpf ?? 'Sem CPF' }})
                                    </option>
                                @endforeach
                            </select>
                            <div id="cliente-pessoa-existente-ajuda" class="form-text mt-2">Ao selecionar uma pessoa existente, o cadastro usará os dados já registrados dessa pessoa.</div>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        {{-- Form para Nova Pessoa --}}
        <div id="feux-cliente-dados" class="card mb-4">
            <div class="card-header bg-dark text-white fw-bold">
                Dados Pessoais (Nova Pessoa)
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="nome" class="form-label">Nome Completo *</label>
                        <input type="text" class="form-control" id="nome" name="nome" value="{{ old('nome') }}" placeholder="Ex: João Silva" autocomplete="name">
                    </div>

                    <div class="col-md-6">
                        <label for="email" class="form-label">E-mail</label>
                        <input type="email" class="form-control" id="email" name="email" value="{{ old('email') }}" placeholder="cliente@email.com" autocomplete="email">
                    </div>

                    <div class="col-md-3">
                        <label for="cpf" class="form-label">CPF</label>
                        <input type="text" class="form-control" id="cpf" name="cpf" value="{{ old('cpf') }}" placeholder="000.000.000-00" maxlength="14" autocomplete="off" inputmode="numeric">
                    </div>

                    <div class="col-md-3">
                        <label for="rg" class="form-label">RG</label>
                        <input type="text" class="form-control" id="rg" name="rg" value="{{ old('rg') }}" placeholder="00.000.000-0" maxlength="12" autocomplete="off">
                    </div>

                    <div class="col-md-3">
                        <label for="data_nascimento" class="form-label">Data de Nascimento</label>
                        <input type="date" class="form-control" id="data_nascimento" name="data_nascimento" value="{{ old('data_nascimento') }}">
                    </div>

                    <div class="col-md-3">
                        <label for="telefone_1" class="form-label">Telefone Principal</label>
                        <input type="text" class="form-control" id="telefone_1" name="telefone_1" value="{{ old('telefone_1') }}" placeholder="(00) 00000-0000" maxlength="15" autocomplete="tel" inputmode="tel">
                    </div>

                    <div class="col-md-4">
                        <label for="telefone_2" class="form-label">Telefone Secundário</label>
                        <input type="text" class="form-control" id="telefone_2" name="telefone_2" value="{{ old('telefone_2') }}" placeholder="(00) 00000-0000" maxlength="15" autocomplete="off" inputmode="tel">
                    </div>

                    {{-- Switch para geração de usuário e senha --}}
                    <div class="col-12 mt-3">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="criar_usuario" name="criar_usuario" value="1" {{ old('criar_usuario') ? 'checked' : '' }}>
                            <label class="form-check-label fw-bold" for="criar_usuario">
                                Criar conta de acesso ao sistema com senha gerada automaticamente? (Requer preenchimento do e-mail)
                            </label>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Dados do Cliente (Pontos) --}}
        <div id="feux-cliente-fidelidade" class="card mb-4">
            <div class="card-header bg-secondary text-white fw-bold">
                Dados do Cliente
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label for="pontos" class="form-label">Pontos Iniciais (Fidelidade)</label>
                        <input type="number" class="form-control" id="pontos" name="pontos" value="{{ old('pontos', 0) }}" min="0" inputmode="numeric">
                    </div>
                </div>
            </div>
        </div>

        {{-- Confirmação e Submissão --}}
        <div id="feux-cliente-confirmacao" class="row mb-3">
            <div class="col">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="confirmacao" required>
                    <label class="form-check-label" for="confirmacao">
                        Confirmo que todas as informações adicionadas são verdadeiras.
                    </label>
                </div>
            </div>
        </div>

        <div class="row mb-3">
            <div class="col text-center">
                <button type="submit" class="btn btn-success btn-lg">
                    <i class="bi bi-check-circle"></i> Cadastrar Cliente
                </button>
                <a href="{{ route('clientes.index') }}" class="btn btn-secondary btn-lg ms-2">
                    <i class="bi bi-arrow-left"></i> Voltar
                </a>
            </div>
        </div>
    </form>
</section>

@endsection

@section('scripts')
    @vite(['resources/js/cadUser.js'])
@endsection
