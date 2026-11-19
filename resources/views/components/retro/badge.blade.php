@props(['tone' => 'neutral', 'icon' => null])

<span {{ $attributes->class(['retro-badge', 'retro-badge-' . $tone]) }}>
    @if ($icon)<i class="bi {{ $icon }}" aria-hidden="true"></i>@endif{{ $slot }}
</span>