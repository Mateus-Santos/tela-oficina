{{-- FEUX G16: campos compartilhados pelo cadastro e pela edicao, sem alterar nomes ou Requests. --}}
@php
    $veiculoAtual = $veiculo ?? null;
@endphp
<div class="card feux-veiculos-g16__form-card">
    <div class="card-body">
        <h2 class="h5"><i class="bi bi-car-front" aria-hidden="true"></i> Identificação do modelo</h2>
        <p class="text-muted">Este cadastro define o modelo de veículo. O vínculo com um cliente é realizado em Veículos dos Clientes.</p>
        <div class="row g-3">
            <div class="col-12 col-md-6">
                <label class="form-label" for="montadora_id">Montadora <span aria-hidden="true">*</span></label>
                <select class="form-select" id="montadora_id" name="montadora_id" required
                    @if($errors->has('montadora_id')) aria-invalid="true" aria-describedby="erro-montadora-veiculo" @endif>
                    <option value="">Selecione a montadora</option>
                    @foreach ($montadoras as $montadora)
                        <option value="{{ $montadora->id }}"
                            @selected((string) old('montadora_id', $veiculoAtual?->montadora_id) === (string) $montadora->id)>
                            {{ $montadora->nome }}
                        </option>
                    @endforeach
                </select>
                @error('montadora_id')
                    <p class="invalid-feedback d-block" id="erro-montadora-veiculo">{{ $message }}</p>
                @enderror
            </div>
            <div class="col-12 col-md-6">
                <label class="form-label" for="nome">Nome do veículo <span aria-hidden="true">*</span></label>
                <input class="form-control" id="nome" name="nome" type="text" maxlength="255" required
                    autocomplete="off" placeholder="Ex.: Onix, Corolla, Strada"
                    value="{{ old('nome', $veiculoAtual?->nome) }}"
                    @if($errors->has('nome')) aria-invalid="true" aria-describedby="erro-nome-veiculo" @endif>
                @error('nome')
                    <p class="invalid-feedback d-block" id="erro-nome-veiculo">{{ $message }}</p>
                @enderror
            </div>
        </div>
    </div>
</div>
