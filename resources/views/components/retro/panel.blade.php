@props(['title' => null, 'icon' => null, 'flush' => false])

<section {{ $attributes->class(['retro-panel']) }}>
    @if ($title)
        <header class="retro-panel-header">
            <span class="retro-dots" aria-hidden="true"><i></i><i></i><i></i></span>
            @if ($icon)<i class="bi {{ $icon }}" aria-hidden="true"></i>@endif
            <h2 class="retro-panel-title">{{ $title }}</h2>
            @isset($actions)
                <div class="ms-auto">{{ $actions }}</div>
            @endisset
        </header>
    @endif
    <div @class(['retro-panel-body', 'p-0' => $flush])>{{ $slot }}</div>
</section>