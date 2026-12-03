@props([
    'title',
    'eyebrow' => 'Financeiro pessoal',
    'subtitle' => '',
    'backUrl' => null,
    'backLabel' => 'Voltar',
])
<header class="sos-socios__hero">
    <div class="sos-socios__hero-main">
        <span class="sos-socios__eyebrow"><i class="bi bi-people" aria-hidden="true"></i> {{ $eyebrow }}</span>
        <h1 class="sos-socios__title">{{ $title }}</h1>
        @if($subtitle)
            <p class="sos-socios__subtitle">{{ $subtitle }}</p>
        @endif
    </div>
    @if($backUrl)
        <a class="btn sos-socios__back" href="{{ $backUrl }}"><i class="bi bi-arrow-left" aria-hidden="true"></i> {{ $backLabel }}</a>
    @endif
</header>
