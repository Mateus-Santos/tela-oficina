@extends('layouts.layout')

@section('content')
<div class="container cadastro feux-moderno sos-ds-page sos-ds-p03c sos-ds-p03c--transaction" data-feux-est-g26>
    <x-list-header
        title="SAÍDA DE ESTOQUE"
        eyebrow="Operações / Estoque"
        description="Registre a baixa somente após conferir produto, quantidade e saldo."
        icon="bi-box-arrow-right"
        create-route="estoque.index"
        create-text="Voltar"
        create-icon="bi-arrow-left"
    />

    {{-- G26: orientacao visual; formulario e endpoint originais permanecem. --}}
    <nav class="feux-est-g26__nav" aria-label="Navegação desta operação">
        <a href="#feux-est-g26-resumo-produto"><i class="bi bi-box-seam" aria-hidden="true"></i> Conferir produto</a>
        <a href="#feux-est-g26-operacao"><i class="bi bi-pencil-square" aria-hidden="true"></i> Preencher operação</a>
    </nav>
    <p class="feux-est-g26__aviso" role="note">A saída registra uma movimentação de baixa após a confirmação. Confira o saldo atual e a quantidade informada antes de enviar.</p>

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <span id="feux-est-g26-resumo-produto" class="feux-est-g26__ancora" aria-hidden="true"></span>
    <section class="sos-ds-panel sos-ds-panel--form" aria-label="Conferir e registrar operação">
        <header class="sos-ds-panel__head"><h2 class="sos-ds-panel__title">Produto e operação</h2><p class="sos-ds-panel__description">Revise os dados abaixo antes da confirmação no formulário original.</p></header>
    <div class="card feux-est-g26__form-card">
        <div class="card-body">
            <div class="mb-4">
                <h5 class="mb-1">
                    <i class="bi bi-box-seam"></i>
                    {{ $produto->nome }}
                </h5>

                <div class="text-muted">
                    Código do produto:
                    <strong>{{ $produto->codigo }}</strong>

                    <span class="mx-1">·</span>

                    Ref. fabricante:
                    <strong>{{ $produto->codigo_fabricante }}</strong>
                </div>
            </div>

            <div class="row mb-4">
                <div class="col-md-4">
                    <div class="border rounded p-3">
                        <small class="text-muted d-block">Estoque atual</small>
                        <strong class="fs-4">
                            {{ number_format($produto->quantidade, 3, ',', '.') }}
                        </strong>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="border rounded p-3">
                        <small class="text-muted d-block">Estoque mínimo</small>
                        <strong class="fs-4">
                            {{ number_format($produto->estoque_minimo, 3, ',', '.') }}
                        </strong>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="border rounded p-3">
                        <small class="text-muted d-block">Preço unitário</small>
                        <strong class="fs-4">
                            R$ {{ number_format($produto->preco_uni, 2, ',', '.') }}
                        </strong>
                    </div>
                </div>
            </div>

            <span id="feux-est-g26-operacao" class="feux-est-g26__ancora" aria-hidden="true"></span>
            <form data-feux-form="true"
                method="POST"
                action="{{ route('estoque.registrarSaida', $produto) }}"
            >
                @csrf

                <div class="mb-3">
                    <label for="quantidade" class="form-label">
                        Quantidade da saída
                        <span class="text-danger">*</span>
                    </label>

                    <input
                        type="number"
                        name="quantidade"
                        id="quantidade"
                        class="form-control @error('quantidade') is-invalid @enderror"
                        value="{{ old('quantidade') }}"
                        min="0.001"
                        step="0.001"
                        required
                    >

                    @error('quantidade')
                        <div class="invalid-feedback">
                            {{ $message }}
                        </div>
                    @enderror

                    <div class="form-text">
                        Máximo disponível:
                        {{ number_format($produto->quantidade, 3, ',', '.') }}
                    </div>
                </div>

                <div class="mb-4">
                    <label for="observacoes" class="form-label">
                        Observação
                    </label>

                    <textarea
                        name="observacoes"
                        id="observacoes"
                        class="form-control @error('observacoes') is-invalid @enderror"
                        rows="4"
                        maxlength="1000"
                        placeholder="Informe o motivo da saída, se necessário..."
                    >{{ old('observacoes') }}</textarea>

                    @error('observacoes')
                        <div class="invalid-feedback">
                            {{ $message }}
                        </div>
                    @enderror
                </div>

                <div class="d-flex gap-2">
                    <a
                        href="{{ route('estoque.index') }}"
                        class="btn btn-outline-secondary"
                    >
                        <i class="bi bi-x-lg"></i>
                        Cancelar
                    </a>

                    <button
                        type="submit"
                        class="btn btn-danger"
                    >
                        <i class="bi bi-box-arrow-right"></i>
                        Registrar saída
                    </button>
                </div>
            </form>
        </div>
    </div>
    </section>
</div>
@endsection
