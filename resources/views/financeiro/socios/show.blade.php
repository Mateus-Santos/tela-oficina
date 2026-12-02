@extends('layouts.layout')

@section('content')
<main class="container cadastro feux-moderno sos-ds-page sos-socios sos-socios--show" data-feux-socios="show">
    <x-socios-page-header :title="$socio->nome" eyebrow="Painel do sócio" subtitle="Dívidas, parcelas e retiradas registradas." :back-url="route('socios-financeiro.index')" back-label="Todos os sócios" />
    <nav class="sos-socios__quicknav" aria-label="Seções do financeiro pessoal">
        <a class="sos-socios__quicknav-link" href="#socios-contas">Contas a pagar</a>
        <a class="sos-socios__quicknav-link" href="#socios-nova-conta">Nova dívida</a>
        <a class="sos-socios__quicknav-link" href="#socios-retiradas">Retiradas</a>
        <a class="sos-socios__quicknav-link" href="#socios-historico">Histórico</a>
        <a class="sos-socios__quicknav-link sos-socios__quicknav-link--primary" href="{{ route('socios-financeiro.receber.index', $socio) }}"><i class="bi bi-arrow-down-circle" aria-hidden="true"></i> Contas a receber</a>
    </nav>
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $erro)<li>{{ $erro }}</li>@endforeach</ul></div>@endif
    @php
        $saldo = $socio->contas->where('status','!=','cancelada')->sum(fn($c) => $c->saldo);
        $retiradas = $socio->retiradas->whereNull('estornado_em');
        $totalRetiradas = $retiradas->sum(fn($r) => (float)$r->valor);
        $retiradasDividas = $retiradas->where('tipo','pagamento_divida')->sum(fn($r) => (float)$r->valor);
        $remuneracao = $retiradas->where('tipo','remuneracao')->sum(fn($r) => (float)$r->valor);
    @endphp
    <div class="row g-3 mb-4 sos-socios__metrics">
        <div class="col-md-4"><div class="card shadow-sm"><div class="card-body text-start"><div class="text-muted small">Saldo das dívidas</div><div class="fs-4 fw-bold">R$ {{ number_format($saldo,2,',','.') }}</div></div></div></div>
        <div class="col-md-4"><div class="card shadow-sm"><div class="card-body text-start"><div class="text-muted small">Total de saídas pela oficina</div><div class="fs-4 fw-bold">R$ {{ number_format($totalRetiradas,2,',','.') }}</div></div></div></div>
        <div class="col-md-4"><div class="card shadow-sm"><div class="card-body text-start"><div class="text-muted small">Para dívidas / Remuneração</div><div class="fw-bold">R$ {{ number_format($retiradasDividas,2,',','.') }} / R$ {{ number_format($remuneracao,2,',','.') }}</div></div></div></div>
    </div>

    <div class="card sos-socios__panel shadow-sm mb-4" id="socios-nova-conta">
        <div class="card-header fw-bold text-start">Nova dívida pessoal</div>
        <div class="card-body text-start">
            <form method="POST" action="{{ route('socios-financeiro.contas.store',$socio) }}" class="row g-3" data-socios-cadastro>
                @csrf
                <div class="col-md-6"><label class="form-label" for="descricao">Descrição</label><input class="form-control" id="descricao" name="descricao" required maxlength="255" value="{{ old('descricao') }}" placeholder="Ex.: financiamento do veículo"></div>
                <div class="col-md-3"><label class="form-label" for="credor">Credor</label><input class="form-control" id="credor" name="credor" maxlength="255" value="{{ old('credor') }}"></div>
                <div class="col-md-3"><label class="form-label" for="categoria">Categoria</label><select name="categoria" id="categoria" class="form-select" required>@foreach($categorias as $categoria)<option value="{{ $categoria }}" @selected(old('categoria')===$categoria)>{{ $categoria }}</option>@endforeach</select></div>
                <div class="col-md-3"><label class="form-label" for="valor">Valor total (R$)</label><input class="form-control" id="valor" name="valor" type="number" step="0.01" min="0.01" required value="{{ old('valor') }}"></div>
                <div class="col-md-3"><label class="form-label" for="data_emissao">Data de emissão</label><input class="form-control" id="data_emissao" name="data_emissao" type="date" required value="{{ old('data_emissao',today()->toDateString()) }}"></div>
                <div class="col-md-3"><label class="form-label" for="primeiro_vencimento">Primeiro vencimento</label><input class="form-control" id="primeiro_vencimento" name="primeiro_vencimento" type="date" required value="{{ old('primeiro_vencimento') }}"></div>
                <div class="col-md-3"><label class="form-label" for="quantidade_parcelas">Nº parcelas mensais</label><input class="form-control" id="quantidade_parcelas" name="quantidade_parcelas" type="number" min="1" max="120" required value="{{ old('quantidade_parcelas',1) }}"></div>
                <div class="col-12">
                    <div class="form-check">
                        <input class="form-check-input" id="personalizar_parcelas" type="checkbox" name="personalizar_parcelas" value="1" data-personalizar-parcelas @checked(old('personalizar_parcelas'))>
                        <label class="form-check-label" for="personalizar_parcelas">Definir valores e vencimentos diferentes para cada parcela</label>
                    </div>
                </div>
                <div class="col-12" data-painel-parcelas hidden>
                    <div class="table-responsive border rounded"><table data-socios-table="parcelas-nova" class="sos-socios__table table table-sm align-middle mb-0">
                        <thead><tr><th>Parcela</th><th>Valor (R$)</th><th>Vencimento</th></tr></thead>
                        <tbody data-linhas-parcelas></tbody>
                    </table></div>
                    <p class="small mt-2" data-resumo-parcelas role="status">A soma deve ser igual ao valor total da dívida.</p>
                </div>
                <div class="col-md-9"><label class="form-label" for="observacoes">Observações</label><input class="form-control" id="observacoes" name="observacoes" value="{{ old('observacoes') }}"></div>
                <div class="col-md-3 d-flex align-items-end"><button class="btn btn-primary w-100" type="submit">Cadastrar dívida</button></div>
            </form>
            <p class="small text-muted mt-2 mb-0">Por padrão, parcelas iguais. Ative a personalização para ajustar valores e vencimentos por parcela; a soma deve corresponder ao valor total.</p>
        </div>
    </div>

    <div class="card sos-socios__panel shadow-sm mb-4" id="socios-contas">
        <div class="card-header fw-bold text-start">Contas e parcelas</div>
        <div class="table-responsive"><table data-socios-table="contas" class="sos-socios__table table table-hover align-middle text-start mb-0">
            <thead><tr><th>Descrição</th><th>Credor</th><th>Categoria</th><th>Valor</th><th>Saldo</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse($socio->contas as $conta)
            <tr>
                <td data-label="Descrição">{{ $conta->descricao }}</td><td data-label="Credor">{{ $conta->credor ?? '—' }}</td><td data-label="Categoria">{{ $conta->categoria }}</td>
                <td data-label="Valor">R$ {{ number_format((float)$conta->valor,2,',','.') }}</td>
                <td data-label="Saldo">R$ {{ number_format($conta->saldo,2,',','.') }}</td><td data-label="Situação">{{ str_replace('_',' ',$conta->status) }}</td>
                <td data-label="Acesso"><a class="btn btn-outline-primary btn-sm" href="{{ route('socios-financeiro.contas.show',[$socio,$conta]) }}">Parcelas / pagar</a></td>
            </tr>
            @empty
            <tr><td class="sos-socios__empty text-center py-4 text-muted" colspan="7">Nenhuma dívida cadastrada.</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </div>

    <div class="card sos-socios__panel shadow-sm mb-4" id="socios-retiradas">
        <div class="card-header fw-bold text-start">Registrar saída da oficina para o sócio</div>
        <div class="card-body text-start">
            <form method="POST" action="{{ route('socios-financeiro.retiradas.store',$socio) }}" class="row g-3">
                @csrf
                <div class="col-md-3"><label class="form-label" for="tipo">Natureza</label><select class="form-select" id="tipo" name="tipo" required><option value="retirada_livre">Retirada pessoal livre</option><option value="remuneracao">Remuneração (verificar duplicidade)</option></select></div>
                <div class="col-md-3"><label class="form-label" for="valor_saida">Valor (R$)</label><input class="form-control" id="valor_saida" name="valor" type="number" min="0.01" step="0.01" required></div>
                <div class="col-md-3"><label class="form-label" for="data_retirada">Data</label><input class="form-control" id="data_retirada" name="data_retirada" type="date" required value="{{ today()->toDateString() }}"></div>
                <div class="col-md-3 d-flex align-items-end"><button class="btn btn-outline-primary w-100" type="submit">Registrar saída</button></div>
                <div class="col-12"><label class="form-label" for="observacoes_saida">Observações</label><input class="form-control" id="observacoes_saida" name="observacoes" maxlength="5000"></div>
            </form>
            <div class="alert alert-warning small mt-3 mb-0">Não registre aqui novamente pagamentos de dívidas feitos pela oficina: eles geram retirada automática. Se o salário já está lançado em outro módulo, não duplique a remuneração. Este controle ainda não movimenta o caixa empresarial automaticamente.</div>
        </div>
    </div>

    <div class="card sos-socios__panel shadow-sm" id="socios-historico">
        <div class="card-header fw-bold text-start">Histórico de retiradas / remuneração</div>
        <div class="table-responsive"><table data-socios-table="retiradas" class="sos-socios__table table table-sm align-middle text-start mb-0">
            <thead><tr><th>Data</th><th>Natureza</th><th>Valor</th><th>Situação</th><th>Observações</th><th></th></tr></thead>
            <tbody>
            @forelse($socio->retiradas as $retirada)
            <tr>
                <td data-label="Data">{{ $retirada->data_retirada->format('d/m/Y') }}</td>
                <td data-label="Natureza">{{ str_replace('_',' ',$retirada->tipo) }}</td>
                <td data-label="Valor">R$ {{ number_format((float)$retirada->valor,2,',','.') }}</td>
                <td data-label="Situação">{{ $retirada->estornado_em ? 'Estornada' : 'Ativa' }}</td>
                <td data-label="Observações">{{ $retirada->observacoes }}</td>
                <td data-label="Ações">
                    @if(!$retirada->estornado_em && !$retirada->pagamento_conta_pagar_socio_id)
                    <form method="POST" action="{{ route('socios-financeiro.retiradas.estornar',[$socio,$retirada]) }}" class="d-flex gap-1 align-items-center">
                        @csrf <input name="motivo" class="form-control form-control-sm" placeholder="Motivo do estorno" minlength="5" required><button class="btn btn-outline-danger btn-sm">Estornar</button>
                    </form>
                    @endif
                </td>
            </tr>
            @empty<tr><td class="sos-socios__empty text-center py-3 text-muted" colspan="6">Sem retiradas.</td></tr>@endforelse
            </tbody>
        </table></div>
    </div>
</main>
@endsection

@section('scripts')
    @vite('resources/js/financeiro/socios-parcelas.js')
@endsection
