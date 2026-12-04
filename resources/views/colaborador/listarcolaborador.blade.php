@extends('layouts.layout')

@section('content')
    <div class="container cadastro feux-moderno feux-colaboradores">
        <div
            class="d-flex justify-content-between align-items-center mb-3"
        >
            <h1>LISTAR COLABORADORES</h1>

            <a
                href="{{ route('colaboradores.create') }}"
                class="btn btn-success"
            >
                Cadastrar colaborador
            </a>
        </div>
        <p class="feux-colaborador-descricao" role="note">Editar colaborador altera dados bancários e vínculo. Editar conta altera dados cadastrais do usuário. Remover vínculo mantém a conta ativa como cliente; Excluir conta remove o acesso e o vínculo (sujeito às proteções do banco).</p>


        <table class="table">
            <thead>
                <tr>
                    <th scope="col">ID</th>
                    <th scope="col">Nome</th>
                    <th scope="col">Chave Pix</th>
                    <th scope="col">Conta Banco</th>
                    <th scope="col">E-mail</th>
                    <th scope="col">Editar</th>
                    <th scope="col">Excluir</th>
                </tr>
            </thead>

            <tbody>
                @forelse ($colaboradores as $colaborador)
                    <tr>
                        <td>
                            {{ $colaborador->id }}
                        </td>

                        <td>
                            {{ $colaborador->user->name }}
                        </td>

                        <td>
                            {{ $colaborador->chave_pix }}
                        </td>

                        <td>
                            {{ $colaborador->conta_banco }}
                        </td>

                        <td>
                            {{ $colaborador->user->email }}
                        </td>

                        <td class="feux-colaborador-acoes">
                            <a
                                href="{{ route(
                                    'colaboradores.edit',
                                    $colaborador->id
                                ) }}"
                                class="btn btn-info"
                            >
                                <i class="bi bi-pencil-square"></i>
                                Editar
                            </a>

                            <a href="{{ route('users.edit', $colaborador->user) }}"
                               class="btn btn-outline-primary btn-sm" aria-label="Editar conta de acesso de {{ $colaborador->user->name }}">
                                <i class="bi bi-person-gear" aria-hidden="true"></i> Editar conta
                            </a>
</td>

                        <td class="feux-colaborador-acoes">
                            <form
                                action="{{ route(
                                    'colaboradores.destroy',
                                    $colaborador->id
                                ) }}"
                                method="POST"
                             onsubmit="return confirm('Remover o vínculo de colaborador? O usuário continuará cadastrado com perfil de cliente.');">
                                @csrf
                                @method('DELETE')

                                <button
                                    type="submit"
                                    class="btn btn-danger delete-btn"
                                >
                                    <i class="bi bi-trash3"></i>
                                    Remover vínculo
                                </button>
                            </form>

                            @if (! auth()->user()->is($colaborador->user))
                                <form action="{{ route('users.destroy', $colaborador->user) }}"
                                      method="POST"
                                      onsubmit="return confirm('EXCLUIR definitivamente a conta de acesso deste usuário? O vínculo de colaborador também será removido. A operação não poderá ser desfeita.');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-outline-danger btn-sm"
                                            aria-label="Excluir conta de acesso de {{ $colaborador->user->name }}">
                                        <i class="bi bi-person-x" aria-hidden="true"></i> Excluir conta
                                    </button>
                                </form>
                            @else
                                <small class="text-muted">A própria conta não pode ser excluída.</small>
                            @endif
</td>
                    </tr>
                @empty
                    <tr>
                        <td
                            colspan="7"
                            class="text-center"
                        >
                            Nenhum colaborador cadastrado.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
