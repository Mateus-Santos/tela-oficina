@extends('layouts.layout')

@section('content')
    <div class="container cadastro feux-moderno sos-ds-page sos-ds-p03e sos-ds-p03e--user sos-ds-p03e--list" data-feux-us-g27>
        <header class="list-header sos-ds-p03e__hero">
            <div class="sos-ds-heading__copy">
                <span class="sos-ds-heading__eyebrow">Administração de acesso</span>
                <h1><i class="bi bi-people-fill" aria-hidden="true"></i> Usuários</h1>
                <p class="sos-ds-heading__description">Consulte usuários, confira seus perfis e acesse somente as ações autorizadas.</p>
            </div>

            <a
                href="{{ route('users.create') }}"
                class="btn btn-success"
            >
                <i class="bi bi-plus-circle"></i>
                Cadastrar Usuário
            </a>
        </header>

        {{-- G27: navegação e contagem; o toggle Livewire continua unico por usuario. --}}
        <nav class="feux-us-g27__nav sos-ds-p03e__nav" aria-label="Navegação de usuários">
            <a href="#feux-us-g27-lista"><i class="bi bi-people" aria-hidden="true"></i> Lista de usuários</a>
            <a href="{{ route('users.create') }}"><i class="bi bi-person-plus" aria-hidden="true"></i> Cadastrar usuário</a>
        </nav>
        <section class="sos-ds-metrics sos-ds-metrics--two" aria-label="Resumo da lista">
            <div class="sos-ds-metric">
                <div class="sos-ds-metric__top">
                    <span class="sos-ds-metric__label">Registros nesta consulta</span>
                    <i class="bi bi-people sos-ds-metric__icon" aria-hidden="true"></i>
                </div>
                <strong class="sos-ds-metric__value">{{ $users->count() }}</strong>
                <span class="sos-ds-metric__hint">{{ $users->count() === 1 ? 'Usuário encontrado' : 'Usuários encontrados' }}</span>
            </div>
            <div class="sos-ds-metric sos-ds-p03e__notice" role="note">
                <span class="sos-ds-metric__label">Controle de acesso</span>
                <p class="sos-ds-metric__hint mb-0">Ativação e exclusão dependem das permissões atuais do sistema. Nenhum status é alterado automaticamente.</p>
            </div>
        </section>

        @if (session('success'))
            <div class="alert alert-success">
                {{ session('success') }}
            </div>
        @endif

        <span id="feux-us-g27-lista" class="feux-us-g27__ancora" aria-hidden="true"></span>
        <section class="sos-ds-p03e__results" aria-labelledby="sos-ds-p03e-users-results">
        <div class="sos-ds-p03e__section-heading">
            <div>
                <h2 id="sos-ds-p03e-users-results">Pessoas cadastradas</h2>
                <p>A visualização em cartões no celular mantém os mesmos controles e a mesma autorização.</p>
            </div>
        </div>
        <div class="table-responsive feux-us-g27__tabela">
            <table class="table table-striped table-hover align-middle feux-us-g27__table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nome Completo</th>
                        <th>Perfil</th>
                        <th>Data de Nascimento</th>
                        <th>E-mail</th>
                        <th>CPF</th>
                        <th>Telefone Principal</th>
                        <th>Ativado</th>
                        <th>Detalhes</th>
                        <th>Editar</th>
                        <th>Excluir</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($users as $user)
                        <tr>
                            <td>
                                {{ $user->id }}
                            </td>

                            <td>
                                {{ $user->name ?? '-' }}
                            </td>

                            <td>
                                {{ ucfirst($user->perfil) }}
                            </td>

                            <td>
                                {{ $user->pessoa?->data_nascimento ?? '-' }}
                            </td>

                            <td>
                                {{ $user->email }}
                            </td>

                            <td>
                                {{ $user->pessoa?->cpf ?? '-' }}
                            </td>

                            <td>
                                {{ $user->pessoa?->telefone_1 ?? '-' }}
                            </td>

                            <td>
                                @livewire(
                                    'toggle-switch',
                                    [
                                        'model' => $user,
                                        'field' => 'status',
                                    ],
                                    key('user-status-'.$user->id)
                                )
                            </td>

                            <td>
                                <a
                                    href="{{ route('users.show', $user) }}"
                                    class="btn btn-success btn-sm"
                                >
                                    <i class="bi bi-eye"></i>
                                </a>
                            </td>

                            <td>
                                <a
                                    href="{{ route('users.edit', $user) }}"
                                    class="btn btn-info btn-sm"
                                >
                                    <i class="bi bi-pencil-square"></i>
                                </a>
                            </td>

                            <td>
                                @if (! auth()->user()->is($user))
                                    <form
                                        action="{{ route('users.destroy', $user) }}"
                                        method="POST"
                                        onsubmit="return confirm('Tem certeza que deseja excluir este usuário?');"
                                    >
                                        @csrf
                                        @method('DELETE')

                                        <button
                                            type="submit"
                                            class="btn btn-danger btn-sm"
                                        >
                                            <i class="bi bi-trash3"></i>
                                        </button>
                                    </form>
                                @else
                                    <span
                                        class="text-muted"
                                        title="Você não pode excluir sua própria conta."
                                    >
                                        —
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td
                                colspan="11"
                                class="text-center"
                            >
                                Nenhum usuário cadastrado.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        </section>
    </div>
@endsection
