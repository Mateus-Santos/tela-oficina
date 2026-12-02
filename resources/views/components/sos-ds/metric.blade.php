@props([
    'label',
    'value',
    'icon' => 'bi-activity',
    'hint' => null,
    'tone' => 'neutral',
])

<div class="sos-ds-metric sos-ds-metric--{{ in_array($tone, ['neutral', 'info', 'success'], true) ? $tone : 'neutral' }}">
    <div class="sos-ds-metric__top">
        <span class="sos-ds-metric__label">{{ $label }}</span>
        <i class="bi {{ $icon }} sos-ds-metric__icon" aria-hidden="true"></i>
    </div>
    <strong class="sos-ds-metric__value">{{ $value }}</strong>
    @if ($hint)
        <span class="sos-ds-metric__hint">{{ $hint }}</span>
    @endif
</div>
