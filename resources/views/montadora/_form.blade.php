{{-- FEUX G17: contrato de nome compartilhado; validacao permanece no Laravel. --}}
<div class="card feux-montadoras-g17__formulario">
    <div class="card-body">
        <h2 class="h5"><i class="bi bi-building" aria-hidden="true"></i> Identificação da montadora</h2>
        <p class="text-muted">Informe o nome da fabricante ou marca do modelo. O cadastro de veículos é independente.</p>
        <div class="row g-3">
            <div class="col-12 col-lg-8">
                <label class="form-label" for="nome">Nome da montadora <span aria-hidden="true">*</span></label>
                <input type="text" id="nome" name="nome" class="form-control"
                    value="{{ old('nome', $montadoraAtual?->nome) }}"
                    placeholder="Ex.: Chevrolet, Fiat, Toyota" maxlength="255" required
                    autocomplete="organization"
                    @if($errors->has('nome')) aria-invalid="true" aria-describedby="erro-montadora-nome" @endif>
                @error('nome')
                    <p class="invalid-feedback d-block" id="erro-montadora-nome">{{ $message }}</p>
                @enderror
            </div>
        </div>
    </div>
</div>
