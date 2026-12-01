@props([
    'title',
    'icon' => null,
    'createRoute' => null,
    'createText' => 'Cadastrar',
    'createIcon' => 'bi-plus-lg',
    'createParams' => [],
    'eyebrow' => null,
    'description' => null,
])

<div class="list-header">
    @if ($eyebrow || $description)
        <div class="sos-ds-heading__copy">
            @if ($eyebrow)
                <span class="sos-ds-heading__eyebrow">{{ $eyebrow }}</span>
            @endif
            <h1>
                @if ($icon)
                    <i class="bi {{ $icon }}" aria-hidden="true"></i>
                @endif
                {{ $title }}
            </h1>
            @if ($description)
                <p class="sos-ds-heading__description">{{ $description }}</p>
            @endif
        </div>
    @else
        <h1>
            @if ($icon)
                <i class="bi {{ $icon }}"></i>
            @endif
            {{ $title }}
        </h1>
    @endif

    @if ($createRoute)
        <a
            href="{{ route($createRoute, $createParams) }}"
            class="btn btn-primary"
        >
            <i class="bi {{ $createIcon }}"></i>
            {{ $createText }}
        </a>
    @endif
</div>
