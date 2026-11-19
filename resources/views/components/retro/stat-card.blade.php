@props(['label', 'value' => null, 'icon' => 'bi-cpu', 'hint' => null])

<div {{ $attributes->class(['retro-stat']) }}>
    <div class="retro-stat-icon" aria-hidden="true"><i class="bi {{ $icon }}"></i></div>
    <div>
        <div class="retro-stat-label">{{ $label }}</div>
        <div class="retro-stat-value">{{ $value ?? '—' }}</div>
        @if ($hint)
            <div class="retro-stat-hint">{{ $hint }}</div>
        @endif
    </div>
</div>