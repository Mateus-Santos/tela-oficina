@php
    $isEdit = isset($compra);
@endphp

@if ($errors->any())
    <div id="compra-erros" class="alert alert-danger" role="alert" tabindex="-1">
        <div class="d-flex align-items-start gap-2">
            <i class="bi bi-exclamation-triangle"></i>

            <div>
                <strong>Não foi possível salvar a compra.</strong>
                <p class="mb-1 mt-2">Os dados de texto foram mantidos. Confira os campos destacados.
                    Por segurança, arquivos enviados precisam ser selecionados novamente.</p>

                <ul class="mb-0 mt-2">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
    <script type="application/json" id="compra-erros-json">@json($errors->getMessages())</script>
@endif

{{-- G14: acoes de salvamento duplicadas visualmente, mesmo submit Laravel. --}}
<nav class="feux-compras-g14__toolbar" aria-label="Acoes rapidas do formulario de compra">
    <div class="feux-compras-g14__summary" role="status" aria-live="polite" aria-atomic="true">
        <strong>{{ $isEdit ? 'Editar Compra #'.$compra->id : 'Nova Compra' }}</strong>
        <span data-feux-g14-qtd>Itens: carregando...</span>
        <span data-feux-g14-total>Valor: calculando...</span>
    </div>
    <div class="feux-compras-g14__links" aria-label="Ir para secao">
        <a href="#feux-compra-g14-dados">Dados</a>
        <a href="#feux-compra-g14-itens">Produtos</a>
        <a href="#feux-compra-g14-valores">Valores</a>
        @unless($isEdit)
            <a href="#feux-compra-g14-anexos">Anexos</a>
        @endunless
    </div>
    <div class="feux-compras-g14__cta">
        <a class="btn btn-outline-secondary" href="{{ $isEdit ? route('compras.show', $compra) : route('compras.index') }}">Voltar sem salvar</a>
        <button class="btn btn-primary" type="submit" data-feux-g14-salvar-topo>
            <i class="bi bi-check-lg" aria-hidden="true"></i>
            {{ $isEdit ? 'Atualizar Compra' : 'Cadastrar Compra' }}
        </button>
    </div>
</nav>

<span id="feux-compra-g14-dados" class="feux-compras-g14__anchor" tabindex="-1"></span>
{{-- DADOS DA COMPRA --}}
<div class="row g-3">

    {{-- FORNECEDOR --}}
    <div class="col-12 col-md-8">
        <label for="fornecedor_id" class="form-label">
            <i class="bi bi-truck"></i>
            Fornecedor *
        </label>

        <select
            name="fornecedor_id"
            id="fornecedor_id"
            class="form-select"
            required
        >
            <option value="">Selecione o fornecedor</option>

            @foreach ($fornecedores as $fornecedor)
                <option
                    value="{{ $fornecedor->id }}"
                    @selected(
                        (string) old(
                            'fornecedor_id',
                            $compra->fornecedor_id ?? ''
                        ) === (string) $fornecedor->id
                    )
                >
                    {{ $fornecedor->nome }}
                </option>
            @endforeach
        </select>
    </div>

    {{-- NÚMERO NF --}}
    <div class="col-12 col-md-4">
        <label for="numero_nf" class="form-label">
            <i class="bi bi-receipt"></i>
            Número da NF *
        </label>

        <input
            type="text"
            name="numero_nf"
            id="numero_nf"
            class="form-control"
            value="{{ old('numero_nf', $compra->numero_nf ?? '') }}"
            maxlength="255"
            required
        >
    </div>

    {{-- SÉRIE --}}
    <div class="col-12 col-md-4">
        <label for="serie_nf" class="form-label">
            <i class="bi bi-hash"></i>
            Série da NF
        </label>

        <input
            type="text"
            name="serie_nf"
            id="serie_nf"
            class="form-control"
            value="{{ old('serie_nf', $compra->serie_nf ?? '') }}"
            maxlength="50"
        >
    </div>

    {{-- CHAVE NF --}}
    <div class="col-12 col-md-8">
        <label for="chave_nf" class="form-label">
            <i class="bi bi-upc-scan"></i>
            Chave de acesso
        </label>

        <input
            type="text"
            name="chave_nf"
            id="chave_nf"
            class="form-control"
            value="{{ old('chave_nf', $compra->chave_nf ?? '') }}"
            minlength="44"
            inputmode="numeric"
            pattern="[0-9]{44}"
            autocomplete="off"
            placeholder="44 dígitos"
            aria-describedby="feux-chave-nf-ajuda"
        >

        <small id="feux-chave-nf-ajuda" class="text-muted">
            Informe os 44 dígitos da chave da NF-e, quando disponível.
        </small>
    </div>

    {{-- DATA EMISSÃO --}}
    <div class="col-12 col-md-4">
        <label for="data_emissao" class="form-label">
            <i class="bi bi-calendar-event"></i>
            Data de emissão
        </label>

        <input
            type="date"
            name="data_emissao"
            id="data_emissao"
            class="form-control"
            value="{{ old(
                'data_emissao',
                isset($compra->data_emissao)
                    ? $compra->data_emissao->format('Y-m-d')
                    : ''
            ) }}"
        >
    </div>

    {{-- DATA ENTRADA --}}
    <div class="col-12 col-md-4">
        <label for="data_entrada" class="form-label">
            <i class="bi bi-calendar-check"></i>
            Data de entrada *
        </label>

        <input
            type="date"
            name="data_entrada"
            id="data_entrada"
            class="form-control"
            value="{{ old(
                'data_entrada',
                isset($compra->data_entrada)
                    ? $compra->data_entrada->format('Y-m-d')
                    : now()->format('Y-m-d')
            ) }}"
            required
        >
    </div>
</div>

<span id="feux-compra-g14-itens" class="feux-compras-g14__anchor" tabindex="-1"></span>
{{-- ITENS --}}
<div class="mt-4">
    <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
        <h2 class="h5 mb-0">
            <i class="bi bi-box-seam"></i>
            Produtos da compra
        </h2>
    </div>

    <div
        id="itens-container"
        class="d-flex flex-column gap-3"
    >
        @php
            $itens = old('itens');

            if ($itens === null && isset($compra)) {
                $itens = $compra->itens->map(function ($item) {
                    return [
                        'produto_id' => $item->produto_id,
                        'descricao' => $item->descricao,
                        'quantidade' => $item->quantidade,
                        'valor_unitario' => $item->valor_unitario,
                        'desconto' => $item->desconto,
                        'valor_total' => $item->valor_total,
                        'produto' => $item->produto,
                    ];
                })->toArray();
            }

            $itens = $itens ?: [[]];
        @endphp

        @foreach ($itens as $index => $item)
            @php
                $produtoSelecionado = $item['produto'] ?? null;
                $valorUnitario = $item['valor_unitario'] ?? '';

                if (
                    $valorUnitario !== '' &&
                    $valorUnitario !== null &&
                    is_numeric($valorUnitario)
                ) {
                    $valorUnitario = number_format(
                        (float) $valorUnitario,
                        2,
                        ',',
                        '.'
                    );
                }
            @endphp

            <div
                class="card shadow-sm compra-item"
                data-item-index="{{ $index }}"
            >
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
                        <h3 class="h6 mb-0">
                            <i class="bi bi-box"></i>
                            Item
                            <span class="item-numero">
                                {{ $index + 1 }}
                            </span>
                        </h3>

                        <button
                            type="button"
                            class="btn btn-danger btn-sm btn-remover-item"
                            title="Remover item"
                        >
                            <i class="bi bi-trash"></i>
                        </button>
                    </div>

                    <div class="row g-3">

                        {{-- PRODUTO --}}
                        <div class="col-12">
                            <label class="form-label">
                                <i class="bi bi-box-seam"></i>
                                Produto *
                            </label>

                            <div class="position-relative">
                                <div class="input-group">
                                    <span class="input-group-text" aria-hidden="true">
                                        <i class="bi bi-search"></i>
                                    </span>
                                    <input
                                        type="search"
                                        class="form-control item-produto-busca"
                                        placeholder="Digite nome, código ou código de barras..."
                                        aria-label="Buscar produto do item"
                                        autocomplete="off"
                                        value="{{ $produtoSelecionado['nome'] ?? ($produtoSelecionado->nome ?? (!empty($item['produto_id']) ? ($item['descricao'] ?? '') : '')) }}"
                                    >
                                    <button
                                        type="button"
                                        class="btn btn-outline-secondary btn-limpar-produto"
                                        title="Limpar produto"
                                        aria-label="Limpar produto"
                                    >
                                        <i class="bi bi-x-lg"></i>
                                    </button>
                                </div>
                                <div
                                    class="list-group position-absolute w-100 shadow-sm item-produto-resultados"
                                    style="z-index: 1050;"
                                ></div>
                            </div>
                            <div class="item-produto-status small text-muted mt-1" role="status" aria-live="polite">
                                {{ empty($item['produto_id']) ? 'Digite para pesquisar.' : 'Produto selecionado.' }}
                            </div>

                            <input
                                type="hidden"
                                name="itens[{{ $index }}][produto_id]"
                                class="item-produto-id"
                                value="{{ $item['produto_id'] ?? '' }}"
                                required
                            >

                            <div
                                class="mt-2 item-produto-selecionado {{ empty($item['produto_id']) ? 'd-none' : '' }}"
                            >
                                <div class="alert alert-light border mb-0 py-2">
                                    <div class="d-flex align-items-center justify-content-between gap-2">
                                        <div class="item-produto-info">
                                            @if ($produtoSelecionado)
                                                <div class="fw-semibold">
                                                    <i class="bi bi-box-seam"></i>
                                                    {{ $produtoSelecionado['nome'] ?? $produtoSelecionado->nome }}
                                                </div>

                                                @if ($produtoSelecionado['codigo'] ?? $produtoSelecionado->codigo ?? null)
                                                    <div class="small text-muted">
                                                        Código do produto:
                                                        {{ $produtoSelecionado['codigo'] ?? $produtoSelecionado->codigo }}
                                                    </div>
                                                @endif

                                                @if ($produtoSelecionado['codigo_fabricante'] ?? $produtoSelecionado->codigo_fabricante ?? null)
                                                    <div class="small text-muted">
                                                        Ref. fabricante:
                                                        {{ $produtoSelecionado['codigo_fabricante'] ?? $produtoSelecionado->codigo_fabricante }}
                                                    </div>
                                                @endif
                                            @elseif (!empty($item['produto_id']))
                                                <div class="fw-semibold">
                                                    <i class="bi bi-box-seam"></i>
                                                    {{ $item['descricao'] ?? 'Produto' }} (produto #{{ $item['produto_id'] }})
                                                </div>
                                            @endif
                                        </div>

                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- DESCRIÇÃO --}}
                        <div class="col-12 col-md-6">
                            <label class="form-label">
                                <i class="bi bi-card-text"></i>
                                Descrição *
                            </label>

                            <input
                                type="text"
                                name="itens[{{ $index }}][descricao]"
                                class="form-control item-descricao"
                                value="{{ $item['descricao'] ?? '' }}"
                                maxlength="255"
                                required
                            >
                        </div>

                        {{-- QUANTIDADE --}}
                        <div class="col-12 col-md-4">
                            <label class="form-label">
                                <i class="bi bi-boxes"></i>
                                Quantidade *
                            </label>

                            <input
                                type="number"
                                name="itens[{{ $index }}][quantidade]"
                                class="form-control item-quantidade"
                                value="{{ $item['quantidade'] ?? 1 }}"
                                min="0.001"
                                step="0.001"
                                required
                            >
                        </div>

                        {{-- VALOR UNITÁRIO --}}
                        <div class="col-12 col-md-4">
                            <label class="form-label">
                                <i class="bi bi-currency-dollar"></i>
                                Valor unitário *
                            </label>

                            <input
                                type="text"
                                inputmode="numeric"
                                name="itens[{{ $index }}][valor_unitario]"
                                class="form-control item-valor-unitario"
                                value="{{ $valorUnitario }}"
                                required
                            >
                        </div>

                        {{-- DESCONTO --}}
                        <div class="col-12 col-md-4">
                            <label class="form-label">
                                <i class="bi bi-percent"></i>
                                Desconto
                            </label>

                            <input
                                type="number"
                                name="itens[{{ $index }}][desconto]"
                                class="form-control item-desconto"
                                value="{{ $item['desconto'] ?? 0 }}"
                                min="0"
                                step="0.01"
                            >
                        </div>

                        {{-- TOTAL ITEM --}}
                        <div class="col-12">
                            <div class="d-flex justify-content-end">
                                <div class="text-end">
                                    <small class="text-muted">
                                        Total do item
                                    </small>

                                    <div class="fw-bold item-valor-total">
                                        R$
                                        {{ number_format(
                                            (float) ($item['valor_total'] ?? 0),
                                            2,
                                            ',',
                                            '.'
                                        ) }}
                                    </div>
                                </div>
                            </div>

                            <input
                                type="hidden"
                                name="itens[{{ $index }}][valor_total]"
                                class="item-valor-total-input"
                                value="{{ $item['valor_total'] ?? 0 }}"
                            >
                        </div>

                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="mt-3">
        <button
            type="button"
            id="btn-adicionar-item"
            class="btn btn-outline-primary"
        >
            <i class="bi bi-plus-lg"></i>
            Adicionar produto
        </button>
    </div>
</div>

<span id="feux-compra-g14-valores" class="feux-compras-g14__anchor" tabindex="-1"></span>
{{-- VALORES --}}
<div class="card shadow-sm mt-4">
    <div class="card-body">
        <h2 class="h5 mb-3">
            <i class="bi bi-calculator"></i>
            Valores da compra
        </h2>

        <div class="row g-3">

            {{-- VALOR PRODUTOS --}}
            <div class="col-12 col-md-3">
                <label for="valor_produtos" class="form-label">
                    <i class="bi bi-box-seam"></i>
                    Valor dos produtos
                </label>

                <input
                    type="number"
                    name="valor_produtos"
                    id="valor_produtos"
                    class="form-control"
                    value="{{ old(
                        'valor_produtos',
                        $compra->valor_produtos ?? 0
                    ) }}"
                    min="0"
                    step="0.01"
                    readonly
                >
            </div>

            {{-- DESCONTO --}}
            <div class="col-12 col-md-3">
                <label for="desconto" class="form-label">
                    <i class="bi bi-tag"></i>
                    Desconto
                </label>

                <input
                    type="number"
                    name="desconto"
                    id="desconto"
                    class="form-control"
                    value="{{ old(
                        'desconto',
                        $compra->desconto ?? 0
                    ) }}"
                    min="0"
                    step="0.01"
                >
            </div>

            {{-- FRETE --}}
            <div class="col-12 col-md-3">
                <label for="frete" class="form-label">
                    <i class="bi bi-truck"></i>
                    Frete
                </label>

                <input
                    type="number"
                    name="frete"
                    id="frete"
                    class="form-control"
                    value="{{ old(
                        'frete',
                        $compra->frete ?? 0
                    ) }}"
                    min="0"
                    step="0.01"
                >
            </div>

            {{-- OUTRAS DESPESAS --}}
            <div class="col-12 col-md-3">
                <label for="outras_despesas" class="form-label">
                    <i class="bi bi-plus-circle"></i>
                    Outras despesas
                </label>

                <input
                    type="number"
                    name="outras_despesas"
                    id="outras_despesas"
                    class="form-control"
                    value="{{ old(
                        'outras_despesas',
                        $compra->outras_despesas ?? 0
                    ) }}"
                    min="0"
                    step="0.01"
                >
            </div>

            {{-- TOTAL --}}
            <div class="col-12">
                <div class="d-flex justify-content-end">
                    <div class="text-end">
                        <span class="text-muted">
                            Valor total da compra
                        </span>

                        <div
                            id="valor-total-exibicao"
                            class="fs-4 fw-bold"
                        >
                            R$
                            {{ number_format(
                                (float) old(
                                    'valor_total',
                                    $compra->valor_total ?? 0
                                ),
                                2,
                                ',',
                                '.'
                            ) }}
                        </div>
                    </div>
                </div>

                <input
                    type="hidden"
                    name="valor_total"
                    id="valor_total"
                    value="{{ old(
                        'valor_total',
                        $compra->valor_total ?? 0
                    ) }}"
                >
            </div>

        </div>
    </div>
</div>

{{-- OBSERVAÇÕES --}}
<div class="mt-4">
    <label for="observacoes" class="form-label">
        <i class="bi bi-chat-left-text"></i>
        Observações
    </label>

    <textarea
        name="observacoes"
        id="observacoes"
        class="form-control"
        rows="4"
        placeholder="Observações sobre a compra..."
    >{{ old('observacoes', $compra->observacoes ?? '') }}</textarea>
</div>

<span id="feux-compra-g14-anexos" class="feux-compras-g14__anchor" tabindex="-1"></span>
{{-- ANEXOS --}}
@if (!$isEdit)
    @php
        // Erros aninhados: anexos.0.arquivo, anexos.1.tipo etc.
        $anexosTemErros = collect($errors->keys())->contains(
            fn ($campo) => str_starts_with((string) $campo, 'anexos.')
        );
    @endphp
    <div class="card shadow-sm mt-4">
        <div class="card-body">
            <div class="d-flex align-items-center justify-content-between gap-2 flex-wrap">
                <div>
                    <h2 class="h5 mb-1">
                        <i class="bi bi-paperclip"></i>
                        Documentos e anexos
                    </h2>

                    <small class="text-muted">
                        Adicione a NF, XML ou outros documentos relacionados à compra.
                    </small>
                </div>

                <button
                    type="button"
                    class="btn btn-outline-primary"
                    data-bs-toggle="collapse"
                    data-bs-target="#anexos-compra"
                    aria-expanded="{{ $anexosTemErros ? 'true' : 'false' }}"
                    aria-controls="anexos-compra"
                >
                    <i class="bi bi-paperclip"></i>
                    Adicionar anexos
                    <i class="bi bi-chevron-down ms-1"></i>
                </button>
            </div>

            <div
                id="anexos-compra"
                class="collapse mt-4 {{ $anexosTemErros ? 'show' : '' }}"
            >
                @php
                    $anexosAnteriores = old('anexos');
                    $anexosAnteriores = is_array($anexosAnteriores) && count($anexosAnteriores)
                        ? $anexosAnteriores
                        : [[]];
                @endphp
                <div id="anexos-container">
                    @foreach ($anexosAnteriores as $indiceAnexo => $anexoAnterior)
                    <div class="anexo-item border rounded p-3 mb-3">
                        <div class="row g-3 align-items-end">

                            {{-- TIPO --}}
                            <div class="col-12 col-md-4">
                                <label class="form-label">
                                    <i class="bi bi-file-earmark"></i>
                                    Tipo do documento
                                </label>

                                <select
                                    name="anexos[{{ $indiceAnexo }}][tipo]"
                                    class="form-select"
                                >
                                    <option value="">Selecione...</option>
                                    <option value="nf" @selected(($anexoAnterior['tipo'] ?? '') === 'nf')>Nota fiscal</option>
                                    <option value="nf_xml" @selected(($anexoAnterior['tipo'] ?? '') === 'nf_xml')>NF-e XML</option>
                                    <option value="foto" @selected(($anexoAnterior['tipo'] ?? '') === 'foto')>Foto</option>
                                    <option value="comprovante" @selected(($anexoAnterior['tipo'] ?? '') === 'comprovante')>Comprovante</option>
                                    <option value="boleto" @selected(($anexoAnterior['tipo'] ?? '') === 'boleto')>Boleto</option>
                                    <option value="contrato" @selected(($anexoAnterior['tipo'] ?? '') === 'contrato')>Contrato</option>
                                    <option value="orcamento" @selected(($anexoAnterior['tipo'] ?? '') === 'orcamento')>Orçamento</option>
                                    <option value="conta_luz" @selected(($anexoAnterior['tipo'] ?? '') === 'conta_luz')>Conta de luz</option>
                                    <option value="conta_agua" @selected(($anexoAnterior['tipo'] ?? '') === 'conta_agua')>Conta de água</option>
                                    <option value="conta_telefone" @selected(($anexoAnterior['tipo'] ?? '') === 'conta_telefone')>Conta de telefone</option>
                                    <option value="recibo" @selected(($anexoAnterior['tipo'] ?? '') === 'recibo')>Recibo</option>
                                    <option value="outro" @selected(($anexoAnterior['tipo'] ?? '') === 'outro')>Outro</option>
                                </select>
                            </div>

                            {{-- ARQUIVO --}}
                            <div class="col-12 col-md-5">
                                <label class="form-label">
                                    <i class="bi bi-upload"></i>
                                    Arquivo
                                </label>

                                <input
                                    type="file"
                                    name="anexos[{{ $indiceAnexo }}][arquivo]"
                                    class="form-control"
                                    accept=".pdf,.jpg,.jpeg,.png,.webp,.xml"
                                >
                            </div>

                            {{-- REMOVER --}}
                            <div class="col-12 col-md-3">
                                <button
                                    type="button"
                                    class="btn btn-outline-danger btn-remover-anexo"
                                >
                                    <i class="bi bi-trash"></i>
                                    Remover
                                </button>
                            </div>

                            {{-- OBSERVAÇÕES DO ANEXO --}}
                            <div class="col-12">
                                <label class="form-label">
                                    <i class="bi bi-chat-left-text"></i>
                                    Observações
                                </label>

                                <input
                                    type="text"
                                    name="anexos[{{ $indiceAnexo }}][observacoes]"
                                    class="form-control"
                                    maxlength="1000"
                                    placeholder="Observações sobre o documento..."
                                    value="{{ $anexoAnterior['observacoes'] ?? '' }}"
                                >
                            </div>

                        </div>
                    </div>
                    @endforeach
                </div>

                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <button
                        type="button"
                        id="btn-adicionar-anexo"
                        class="btn btn-outline-secondary"
                    >
                        <i class="bi bi-plus-lg"></i>
                        Adicionar outro arquivo
                    </button>
                </div>

                <div class="alert alert-light border mt-3 mb-0">
                    <i class="bi bi-info-circle"></i>
                    PDF, XML, JPG, JPEG ou WEBP — máximo de 2 MB por arquivo.
                    @if ($errors->any())
                        <span class="d-block fw-semibold mt-2 text-danger">Selecione novamente os arquivos antes de reenviar.</span>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endif

{{-- AÇÕES --}}
<div class="d-flex justify-content-end gap-2 mt-4">
    <a
        href="{{ $isEdit
            ? route('compras.show', $compra)
            : route('compras.index') }}"
        class="btn btn-secondary"
    >
        <i class="bi bi-x-lg"></i>
        Cancelar
    </a>

    <button
        type="submit"
        class="btn btn-primary"
    >
        <i class="bi bi-check-lg"></i>
        {{ $isEdit ? 'Atualizar Compra' : 'Cadastrar Compra' }}
    </button>
</div>
