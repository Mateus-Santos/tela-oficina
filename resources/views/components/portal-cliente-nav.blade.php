@props(['active' => 'painel'])

{{-- O catálogo também pode ser consultado por usuário autenticado sem perfil de cliente.
     A navegação privada só aparece quando o perfil autenticado é de cliente. --}}
@if(auth()->user()?->isCliente())
    <nav class="sos-ds-portal__nav" aria-label="Navegação da área do cliente">
        @foreach([
            ['painel', 'cliente.area.index', 'bi-grid-1x2', 'Visão geral'],
            ['produtos', 'cliente.produtos.index', 'bi-box-seam', 'Produtos'],
            ['veiculos', 'cliente.veiculos.index', 'bi-car-front', 'Veículos'],
            ['enderecos', 'cliente.enderecos.index', 'bi-geo-alt', 'Endereços'],
            ['notas', 'cliente.notas.index', 'bi-receipt', 'Notas'],
            ['os', 'cliente.os.index', 'bi-wrench', 'Serviços'],
        ] as $item)
            <a href="{{ route($item[1]) }}"
               class="sos-ds-portal__nav-link {{ $active === $item[0] ? 'is-active' : '' }}"
               @if($active === $item[0]) aria-current="page" @endif>
                <i class="bi {{ $item[2] }}" aria-hidden="true"></i>
                <span>{{ $item[3] }}</span>
            </a>
        @endforeach
        @if(app(\App\Services\Marketing\LiberacaoPortalCliente::class)->permitido(auth()->user(), 'solicitacoes'))
            <a href="{{ route('cliente.solicitacoes.index') }}"
               class="sos-ds-portal__nav-link {{ $active === 'solicitacoes' ? 'is-active' : '' }}"
               @if($active === 'solicitacoes') aria-current="page" @endif>
                <i class="bi bi-chat-square-text" aria-hidden="true"></i>
                <span>Solicitações</span>
            </a>
        @endif
    </nav>
@endif
