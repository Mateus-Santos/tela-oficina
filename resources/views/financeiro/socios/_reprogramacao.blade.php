@if($s02Conta->status !== 'cancelada')
<div class="card shadow-sm mb-4" data-s02-secao>
    <div class="card-header fw-bold text-start">Parcelamento flexível — S02</div>
    <div class="card-body text-start">
        <p class="small text-muted">Adicione parcelas, ajuste valores ou vencimentos e marque parcelas sem movimentações para arquivar. O total deve continuar em R$ {{ number_format((float) $s02Conta->valor, 2, ',', '.') }}. Valores já pagos ou recebidos são protegidos. Para alterar o total da dívida, use o reajuste S01 acima.</p>
        <form method="POST" action="{{ $s02Receber ? route('socios-financeiro.receber.reprogramar', [$socio, $s02Conta]) : route('socios-financeiro.contas.reprogramar', [$socio, $s02Conta]) }}"
              data-s02-form data-s02-total="{{ (int) round((float) $s02Conta->valor * 100) }}">
            @csrf @method('PATCH')
            <div class="table-responsive">
                <table class="table table-sm align-middle text-start">
                    <thead><tr><th>Parcela</th><th>Valor (R$)</th><th>Vencimento</th><th>Liquidado</th><th>Arquivar</th></tr></thead>
                    <tbody data-s02-linhas>
                    @foreach($s02Conta->parcelas as $indice => $parcela)
                        @php
                            $s02Historico = $s02Receber ? $parcela->recebimentos->isNotEmpty() : $parcela->pagamentos->isNotEmpty();
                            $s02Liquidado = $s02Receber ? $parcela->valor_recebido : $parcela->valor_pago;
                        @endphp
                        <tr data-s02-parcela data-s02-liquidado="{{ (int) round($s02Liquidado * 100) }}">
                            <td class="align-middle">#{{ $parcela->numero }}<input type="hidden" name="parcelas[{{ $indice }}][id]" value="{{ $parcela->id }}"></td>
                            <td><label class="visually-hidden" for="s02-valor-{{ $parcela->id }}">Valor parcela {{ $parcela->numero }}</label>
                                <input class="form-control form-control-sm" id="s02-valor-{{ $parcela->id }}" data-s02-valor type="number" min="{{ number_format($s02Liquidado, 2, '.', '') }}" step="0.01" name="parcelas[{{ $indice }}][valor]" value="{{ old('parcelas.'.$indice.'.valor', $parcela->valor) }}" required></td>
                            <td><label class="visually-hidden" for="s02-data-{{ $parcela->id }}">Vencimento parcela {{ $parcela->numero }}</label>
                                <input class="form-control form-control-sm" id="s02-data-{{ $parcela->id }}" data-s02-data type="date" name="parcelas[{{ $indice }}][data_vencimento]" value="{{ old('parcelas.'.$indice.'.data_vencimento', $parcela->data_vencimento->toDateString()) }}" required></td>
                            <td class="small text-nowrap">R$ {{ number_format($s02Liquidado, 2, ',', '.') }}</td>
                            <td>
                                <label class="form-check-label small">
                                    <input class="form-check-input" type="checkbox" data-s02-arquivar name="parcelas[{{ $indice }}][remover]" value="1" @checked(old('parcelas.'.$indice.'.remover')) @disabled($s02Historico)>
                                    <span>{{ $s02Historico ? 'Com histórico' : 'Arquivar' }}</span>
                                </label>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                    <tbody data-s02-novas></tbody>
                </table>
            </div>
            <div class="d-flex gap-2 flex-wrap my-3">
                <button type="button" class="btn btn-outline-primary btn-sm" data-s02-adicionar>Adicionar parcela</button>
                <button type="button" class="btn btn-outline-secondary btn-sm" data-s02-distribuir>Redistribuir saldo automaticamente</button>
            </div>
            <p class="small mb-3" role="status" data-s02-resumo>O valor de todas as parcelas ativas deve corresponder ao total da dívida.</p>
            <div class="row g-2 align-items-end">
                <div class="col-12 col-md-8"><label class="form-label" for="s02-motivo-{{ $s02Receber ? 'receber' : 'pagar' }}">Justificativa da reprogramação</label><input class="form-control" id="s02-motivo-{{ $s02Receber ? 'receber' : 'pagar' }}" name="motivo" minlength="5" maxlength="500" value="{{ old('motivo') }}" placeholder="Ex.: vencimentos renegociados" required></div>
                <div class="col-12 col-md-4"><button class="btn btn-primary w-100" type="submit">Salvar parcelamento</button></div>
            </div>
        </form>
    </div>
</div>
@endif
