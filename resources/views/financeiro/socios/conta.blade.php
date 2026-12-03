@extends('layouts.layout')

@section('content')
<main class="container cadastro feux-moderno sos-ds-page sos-socios sos-socios--conta" data-feux-socios="conta">
    <x-socios-page-header :title="$conta->descricao" eyebrow="Conta pessoal a pagar" :subtitle="'Sócio: ' . $socio->nome . ' · Credor: ' . ($conta->credor ?? 'Não informado')" :back-url="route('socios-financeiro.show', $socio)" back-label="Voltar ao sócio" />
    <nav class="sos-socios__quicknav" aria-label="Seções do financeiro pessoal">
        <a class="sos-socios__quicknav-link" href="#socios-agenda">Parcelas e pagamento</a>
        <a class="sos-socios__quicknav-link" href="#socios-renegociacao">Reajustar e reprogramar</a>
        <a class="sos-socios__quicknav-link" href="#socios-pagamentos">Histórico</a>
        <a class="sos-socios__quicknav-link" href="#socios-anexos">Anexos</a>
    </nav>
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $erro)<li>{{ $erro }}</li>@endforeach</ul></div>@endif
    <div class="row g-3 mb-4 sos-socios__metrics">
        <div class="col-md-4"><div class="card shadow-sm"><div class="card-body text-start"><div class="text-muted small">Valor atual da dívida</div><div class="fs-4 fw-bold">R$ {{ number_format((float)$conta->valor,2,',','.') }}</div></div></div></div>
        <div class="col-md-4"><div class="card shadow-sm"><div class="card-body text-start"><div class="text-muted small">Pago</div><div class="fs-4 fw-bold text-success">R$ {{ number_format($conta->valor_pago,2,',','.') }}</div></div></div></div>
        <div class="col-md-4"><div class="card shadow-sm"><div class="card-body text-start"><div class="text-muted small">Saldo em aberto</div><div class="fs-4 fw-bold">R$ {{ number_format($conta->saldo,2,',','.') }}</div></div></div></div>
    </div>
    @include('financeiro.socios._s01s02_workspace', ['tipo' => 'pagar', 'socio' => $socio, 'alvo' => $conta])

    @if(!in_array($conta->status, ['paga', 'cancelada'], true))
    <details class="sos-socios-s12__legacy mb-4"><summary>Editor anterior de parcelas (compatibilidade)</summary>
    <div class="card sos-socios__panel shadow-sm mb-4" id="socios-editar-parcelas">
        <div class="card-header fw-bold text-start"><i class="bi bi-pencil-square" aria-hidden="true"></i> Editar valores e vencimentos das parcelas</div>
        <div class="card-body text-start">
            <p class="small text-muted">Redistribua os valores sem alterar o total da dívida. Parcelas já pagas não podem ficar abaixo do que foi pago. O histórico dos pagamentos permanece intacto.</p>
            <form method="POST" action="{{ route('socios-financeiro.contas.parcelas.update', [$socio, $conta]) }}" data-socios-edicao data-valor-conta-centavos="{{ (int) round((float) $conta->valor * 100) }}">
                @csrf @method('PATCH')
                <div class="table-responsive"><table data-socios-table="edicao-parcelas" class="sos-socios__table table table-sm align-middle">
                    <thead><tr><th>Parcela</th><th>Valor (R$)</th><th>Vencimento</th><th>Já pago</th></tr></thead>
                    <tbody>
                    @foreach($conta->parcelas as $indice => $parcela)
                        <tr>
                            <td data-label="Parcela" class="align-middle">#{{ $parcela->numero }}<input type="hidden" name="parcelas[{{ $indice }}][id]" value="{{ $parcela->id }}"></td>
                            <td data-label="Valor"><label class="visually-hidden" for="parcela-socio-valor-{{ $parcela->id }}">Valor da parcela {{ $parcela->numero }}</label>
                                <input class="form-control form-control-sm" id="parcela-socio-valor-{{ $parcela->id }}" data-valor-parcela-edit type="number" min="{{ number_format(max(0.01, $parcela->valor_pago), 2, '.', '') }}" step="0.01" required name="parcelas[{{ $indice }}][valor]" value="{{ old('parcelas.'.$indice.'.valor', $parcela->valor) }}"></td>
                            <td data-label="Vencimento"><label class="visually-hidden" for="parcela-socio-data-{{ $parcela->id }}">Vencimento da parcela {{ $parcela->numero }}</label>
                                <input class="form-control form-control-sm" id="parcela-socio-data-{{ $parcela->id }}" type="date" required name="parcelas[{{ $indice }}][data_vencimento]" value="{{ old('parcelas.'.$indice.'.data_vencimento', $parcela->data_vencimento->toDateString()) }}"></td>
                            <td data-label="Já pago" class="align-middle">R$ {{ number_format($parcela->valor_pago, 2, ',', '.') }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table></div>
                <p class="small mb-3" data-resumo-edicao role="status"></p>
                <div class="row g-2 align-items-end">
                    <div class="col-12 col-md-8"><label class="form-label" for="socio-parcelas-motivo">Justificativa da alteração</label><input class="form-control" id="socio-parcelas-motivo" name="motivo" minlength="10" maxlength="500" required placeholder="Ex.: correção conforme extrato do credor"></div>
                    <div class="col-12 col-md-4"><button type="submit" class="btn btn-primary w-100">Salvar parcelas</button></div>
                </div>
            </form>
        </div>
    </div>
    </details>
    @endif
    <div class="card sos-socios__panel shadow-sm mb-4" id="socios-agenda">
        <div class="card-header fw-bold text-start">Agenda de parcelas e pagamentos</div>
        <div class="table-responsive"><table data-socios-table="agenda-pagar" class="sos-socios__table table table-hover align-middle text-start mb-0">
            <thead><tr><th>Parcela</th><th>Vencimento</th><th>Valor</th><th>Pago</th><th>Saldo</th><th>Ação</th></tr></thead>
            <tbody>
            @foreach($conta->parcelas as $parcela)
            <tr>
                <td data-label="Parcela">#{{ $parcela->numero }}</td><td data-label="Vencimento">{{ $parcela->data_vencimento->format('d/m/Y') }}</td>
                <td data-label="Valor">R$ {{ number_format((float)$parcela->valor,2,',','.') }}</td>
                <td data-label="Pago">R$ {{ number_format($parcela->valor_pago,2,',','.') }}</td>
                <td data-label="Saldo">R$ {{ number_format($parcela->saldo,2,',','.') }}</td>
                <td data-label="Ação">
                    @if($parcela->saldo > 0 && $conta->status !== 'cancelada')
                    <form method="POST" action="{{ route('socios-financeiro.pagamentos.store',[$socio,$conta]) }}" class="row g-1 align-items-end sos-socios__entry-form">
                        @csrf
                        <input type="hidden" name="parcela_id" value="{{ $parcela->id }}">
                        <div class="col-sm-3"><label class="small" for="valor_{{ $parcela->id }}">Valor</label><input id="valor_{{ $parcela->id }}" class="form-control form-control-sm" name="valor" type="number" min="0.01" step="0.01" max="{{ $parcela->saldo }}" value="{{ number_format($parcela->saldo,2,'.','') }}" required></div>
                        <div class="col-sm-3"><label class="small" for="origem_{{ $parcela->id }}">Origem</label><select id="origem_{{ $parcela->id }}" class="form-select form-select-sm" name="origem" required><option value="pessoal">Pessoal</option><option value="empresa">Oficina</option></select></div>
                        <div class="col-sm-3"><label class="small" for="data_{{ $parcela->id }}">Pagamento</label><input id="data_{{ $parcela->id }}" type="date" class="form-control form-control-sm" name="data_pagamento" value="{{ today()->toDateString() }}" required></div>
                        <div class="col-sm-3"><button class="btn btn-primary btn-sm w-100" type="submit">Pagar</button></div>
                        <div class="col-12"><label class="small" for="forma_{{ $parcela->id }}">Forma de pagamento (opcional)</label><select id="forma_{{ $parcela->id }}" name="forma_pagamento_id" class="form-select form-select-sm"><option value="">Não informada</option>@foreach($formas as $forma)<option value="{{ $forma->id }}">{{ $forma->nome }}</option>@endforeach</select></div>
                    </form>
                    @else <span class="text-success">Quitada</span> @endif
                </td>
            </tr>
            @endforeach
            </tbody>
        </table></div>
    </div>

    <div class="card sos-socios__panel shadow-sm" id="socios-pagamentos">
        <div class="card-header fw-bold text-start">Histórico de pagamentos e estornos</div>
        <div class="table-responsive"><table data-socios-table="historico-pagar" class="sos-socios__table table table-sm align-middle text-start mb-0">
            <thead><tr><th>Data</th><th>Parcela</th><th>Origem</th><th>Valor</th><th>Status</th><th>Ação</th></tr></thead>
            <tbody>
            @forelse($conta->pagamentos->sortByDesc('id') as $pagamento)
            <tr>
                <td data-label="Data">{{ $pagamento->data_pagamento->format('d/m/Y') }}</td>
                <td data-label="Parcela">#{{ $conta->parcelas->firstWhere('id',$pagamento->parcela_conta_pagar_socio_id)?->numero ?? '—' }}</td>
                <td data-label="Origem">{{ $pagamento->origem === 'empresa' ? 'Oficina (retirada)' : 'Pessoal' }}</td>
                <td data-label="Valor">R$ {{ number_format((float)$pagamento->valor,2,',','.') }}</td>
                <td data-label="Situação">{{ $pagamento->estornado_em ? 'Estornado' : 'Ativo' }}</td>
                <td data-label="Ação">
                    @if(!$pagamento->estornado_em)
                    <form method="POST" action="{{ route('socios-financeiro.pagamentos.estornar',[$socio,$conta,$pagamento]) }}" class="d-flex gap-1 align-items-center">
                        @csrf <input class="form-control form-control-sm" name="motivo" required minlength="5" placeholder="Motivo do estorno"><button class="btn btn-outline-danger btn-sm">Estornar</button>
                    </form>
                    @else <small class="text-muted">{{ $pagamento->motivo_estorno }}</small> @endif
                </td>
            </tr>
            @empty<tr><td class="sos-socios__empty py-3 text-center text-muted" colspan="6">Nenhum pagamento.</td></tr>@endforelse
            </tbody>
        </table></div>
    </div>
    @include('financeiro.socios._anexos')
    <div class="alert alert-info mt-3 small">Pagamentos de origem Oficina registram retirada definitiva no histórico deste sócio. O saldo de caixa empresarial ainda não é lançado automaticamente.</div>
</main>
@endsection

@section('scripts')
    @vite('resources/js/financeiro/socios-parcelas.js')
@endsection
