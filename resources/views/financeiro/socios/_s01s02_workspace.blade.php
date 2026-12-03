{{-- FEUX S01/S02: interface financeira progressiva. Sem regra financeira nova no Blade. --}}
@php
    $ePagar = $tipo === 'pagar';
    $rotas = $ePagar
        ? [route('socios-financeiro.contas.valor.update', [$socio, $alvo]), route('socios-financeiro.contas.reprogramar', [$socio, $alvo])]
        : [route('socios-financeiro.receber.valor.update', [$socio, $alvo]), route('socios-financeiro.receber.reprogramar', [$socio, $alvo])];
    $liquidado = $ePagar ? $alvo->valor_pago : $alvo->valor_recebido;
    $valor = number_format((float) $alvo->valor, 2, '.', '');
    $asParcelas = $alvo->parcelas->map(function ($parcela) use ($ePagar) {
        $movimentos = $ePagar ? $parcela->pagamentos : $parcela->recebimentos;
        return [
            'id' => (int) $parcela->id,
            'numero' => (int) $parcela->numero,
            'valor' => number_format((float) $parcela->valor, 2, '.', ''),
            'data_vencimento' => $parcela->data_vencimento->format('Y-m-d'),
            'liquidado' => number_format((float) ($ePagar ? $parcela->valor_pago : $parcela->valor_recebido), 2, '.', ''),
            'tem_historico' => $movimentos->isNotEmpty(),
            'remover' => false,
        ];
    })->values()->all();
    $acaoAnterior = old('feux_acao');
    if ($acaoAnterior === 'reprogramar') {
        $linhasAnteriores = old('parcelas', []);
        foreach ($asParcelas as $i => &$linha) {
            $antiga = $linhasAnteriores[$i] ?? null;
            if (is_array($antiga) && (string) ($antiga['id'] ?? '') === (string) $linha['id']) {
                $linha['valor'] = (string) ($antiga['valor'] ?? $linha['valor']);
                $linha['data_vencimento'] = (string) ($antiga['data_vencimento'] ?? $linha['data_vencimento']);
                $linha['remover'] = (string) ($antiga['remover'] ?? '0') === '1' && !$linha['tem_historico'];
            }
        }
        unset($linha);
    }
    $configuracao = [
        'tipo' => $tipo,
        'rotas' => ['valor' => $rotas[0], 'parcelas' => $rotas[1]],
        'csrf' => csrf_token(),
        'total' => $valor,
        'liquidado' => number_format((float) $liquidado, 2, '.', ''),
        'status' => (string) $alvo->status,
        'dataMinima' => ($ePagar ? $alvo->data_emissao : $alvo->data_operacao)->format('Y-m-d'),
        'parcelas' => $asParcelas,
        'novas' => $acaoAnterior === 'reprogramar' && is_array(old('novas_parcelas')) ? old('novas_parcelas') : [],
        'novoValor' => $acaoAnterior === 'reajustar' ? (string) old('novo_valor_total', $valor) : $valor,
        'motivoValor' => $acaoAnterior === 'reajustar' ? (string) old('motivo', '') : '',
        'motivoParcelas' => $acaoAnterior === 'reprogramar' ? (string) old('motivo', '') : '',
        'errors' => $errors->toArray(),
        'acaoAnterior' => $acaoAnterior,
    ];
@endphp
<section class="sos-socios-s12" aria-label="Reajuste e parcelamento flexível" id="socios-renegociacao">
    <div class="sos-socios-s12__heading">
        <div>
            <span class="sos-socios-s12__kicker">Financeiro pessoal · S01/S02</span>
            <h2>Renegociar e organizar parcelas</h2>
            <p>Reajuste o valor total ou programe novos vencimentos. Os lançamentos anteriores permanecem protegidos.</p>
        </div>
        <span class="sos-socios-s12__personal">Dinheiro do sócio · separado do caixa da oficina</span>
    </div>
    <div data-socios-s12-root data-socios-s12-config='@json($configuracao)'>
        {{-- Fallback nativo: o Vue o substitui somente depois de montar com sucesso. --}}
        <div data-socios-s12-fallback class="sos-socios-s12__fallback">
            <div class="alert alert-info" role="status">Os controles interativos são carregados com JavaScript. Os formulários abaixo permanecem disponíveis se ele falhar.</div>
            @if($alvo->status !== 'cancelada')
                <form action="{{ $rotas[0] }}" method="POST" class="sos-socios-s12__native">
                    @csrf @method('PATCH')
                    <input type="hidden" name="feux_acao" value="reajustar">
                    <h3>Reajustar total da dívida</h3>
                    <label for="s12-{{ $tipo }}-total" class="form-label">Novo valor total (R$)</label>
                    <input id="s12-{{ $tipo }}-total" name="novo_valor_total" class="form-control" type="number" min="0.01" step="0.01" value="{{ $configuracao['novoValor'] }}" required>
                    <label for="s12-{{ $tipo }}-motivo" class="form-label mt-2">Justificativa (10 a 500 caracteres)</label>
                    <textarea id="s12-{{ $tipo }}-motivo" name="motivo" class="form-control" minlength="10" maxlength="500" required>{{ $configuracao['motivoValor'] }}</textarea>
                    <button class="btn btn-primary mt-3" type="submit">Reajustar total</button>
                </form>
                <form action="{{ $rotas[1] }}" method="POST" class="sos-socios-s12__native mt-3">
                    @csrf @method('PATCH')
                    <input type="hidden" name="feux_acao" value="reprogramar">
                    <h3>Reprogramar parcelas atuais</h3>
                    @foreach($asParcelas as $i => $linha)
                    <fieldset class="sos-socios-s12__native-line">
                        <legend>Parcela #{{ $linha['numero'] }}</legend>
                        <input type="hidden" name="parcelas[{{ $i }}][id]" value="{{ $linha['id'] }}">
                        <label class="form-label">Valor (R$) <input class="form-control" name="parcelas[{{ $i }}][valor]" type="number" min="0" step="0.01" required value="{{ $linha['valor'] }}"></label>
                        <label class="form-label">Vencimento <input class="form-control" name="parcelas[{{ $i }}][data_vencimento]" type="date" min="{{ $configuracao['dataMinima'] }}" required value="{{ $linha['data_vencimento'] }}"></label>
                        <label class="form-check-label"><input class="form-check-input" type="checkbox" name="parcelas[{{ $i }}][remover]" value="1" @disabled($linha['tem_historico'] || (float) $linha['liquidado'] > 0) @checked($linha['remover'])> Arquivar sem histórico</label>
                    </fieldset>
                    @endforeach
                    <label class="form-label" for="s12-{{ $tipo }}-motivo-parcelas">Justificativa (5 a 500 caracteres)</label>
                    <textarea id="s12-{{ $tipo }}-motivo-parcelas" name="motivo" class="form-control" minlength="5" maxlength="500" required>{{ $configuracao['motivoParcelas'] }}</textarea>
                    <button class="btn btn-primary mt-3" type="submit">Salvar reprogramação</button>
                </form>
            @else
                <div class="alert alert-warning">Conta cancelada: reajuste e reprogramação indisponíveis.</div>
            @endif
        </div>
    </div>
</section>
