@extends('layouts.layout')

@section('content')
<main class="container cadastro feux-moderno sos-ds-page sos-socios sos-socios--index" data-feux-socios="index">
    <x-socios-page-header title="Financeiro dos sócios" eyebrow="Visão geral" subtitle="Acompanhe contas pessoais, pagamentos e retiradas, sem confundir com o caixa empresarial." />
    <nav class="sos-socios__quicknav" aria-label="Seções do financeiro pessoal">
        <a class="sos-socios__quicknav-link" href="#socios-lista">Sócios</a>
        <a class="sos-socios__quicknav-link" href="#socios-cadastro">Cadastrar sócio</a>
    </nav>

    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if($errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $erro)<li>{{ $erro }}</li>@endforeach</ul></div>
    @endif

    @php
        $totalDividas = $socios->sum(fn($s) => $s->contas->where('status', '!=', 'cancelada')->sum(fn($c) => (float)$c->valor));
        $totalSaldos = $socios->sum(fn($s) => $s->contas->where('status', '!=', 'cancelada')->sum(fn($c) => $c->saldo));
        $totalRetiradas = $socios->sum(fn($s) => $s->retiradasAtivas->sum(fn($r) => (float)$r->valor));
    @endphp
    <div class="row g-3 mb-4 sos-socios__metrics">
        <div class="col-md-4"><div class="card shadow-sm h-100"><div class="card-body text-start"><div class="small text-muted">Dívidas cadastradas</div><div class="fs-4 fw-bold">R$ {{ number_format($totalDividas,2,',','.') }}</div></div></div></div>
        <div class="col-md-4"><div class="card shadow-sm h-100"><div class="card-body text-start"><div class="small text-muted">Saldo pessoal em aberto</div><div class="fs-4 fw-bold text-danger">R$ {{ number_format($totalSaldos,2,',','.') }}</div></div></div></div>
        <div class="col-md-4"><div class="card shadow-sm h-100"><div class="card-body text-start"><div class="small text-muted">Retiradas registradas (histórico)</div><div class="fs-4 fw-bold">R$ {{ number_format($totalRetiradas,2,',','.') }}</div></div></div></div>
    </div>

    <div class="card sos-socios__panel shadow-sm mb-4" id="socios-cadastro">
        <div class="card-header fw-bold text-start">Cadastrar sócio</div>
        <div class="card-body text-start">
            <form method="POST" action="{{ route('socios-financeiro.store') }}" class="row g-3">
                @csrf
                <div class="col-md-5"><label class="form-label" for="nome">Nome</label><input id="nome" name="nome" class="form-control" maxlength="150" value="{{ old('nome') }}" required></div>
                <div class="col-md-5"><label class="form-label" for="observacoes">Observações</label><input id="observacoes" name="observacoes" class="form-control" maxlength="5000" value="{{ old('observacoes') }}"></div>
                <div class="col-md-2 d-flex align-items-end"><button class="btn btn-primary w-100" type="submit">Cadastrar</button></div>
            </form>
        </div>
    </div>

    <div class="card sos-socios__panel shadow-sm" id="socios-lista">
        <div class="card-header fw-bold text-start">Sócios cadastrados</div>
        <div class="table-responsive">
            <table data-socios-table="socios" class="sos-socios__table table table-hover align-middle text-start mb-0">
                <thead><tr><th>Sócio</th><th>Dívidas</th><th>Saldo</th><th>Retiradas registradas</th><th class="text-end">Acesso</th></tr></thead>
                <tbody>
                @forelse($socios as $socio)
                    <tr>
                        <td data-label="Sócio"><strong>{{ $socio->nome }}</strong></td>
                        <td data-label="Dívidas">{{ $socio->contas->count() }}</td>
                        <td data-label="Saldo">R$ {{ number_format($socio->contas->where('status','!=','cancelada')->sum(fn($c) => $c->saldo),2,',','.') }}</td>
                        <td data-label="Retiradas">R$ {{ number_format($socio->retiradasAtivas->sum(fn($r) => (float)$r->valor),2,',','.') }}</td>
                        <td data-label="Acesso" class="text-end"><a href="{{ route('socios-financeiro.show', $socio) }}" class="btn btn-outline-primary btn-sm">Abrir</a></td>
                    </tr>
                @empty
                    <tr><td class="sos-socios__empty text-center py-4 text-muted" colspan="5">Nenhum sócio cadastrado.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="alert alert-info mt-3 small">As retiradas são registradas neste módulo separadamente. Ainda não alteram automaticamente o saldo de caixa do financeiro empresarial.</div>
</main>
@endsection
