@php
    // route = null berarti modul belum dibuat; ditampilkan nonaktif beserta fase pengerjaannya.
    $groups = [
        'Utama' => [
            ['label' => 'Dashboard', 'icon' => 'bi-terminal', 'route' => 'admin.dashboard', 'active' => 'admin.dashboard'],
        ],
        'Data' => [
            ['label' => 'Kriteria', 'icon' => 'bi-sliders', 'route' => 'admin.criteria.index', 'active' => 'admin.criteria.*'],
            ['label' => 'Alternatif Laptop', 'icon' => 'bi-laptop', 'route' => 'admin.alternatives.index', 'active' => 'admin.alternatives.*'],
                        ['label' => 'Kategori Harga', 'icon' => 'bi-cash-coin', 'route' => 'admin.price-categories.index', 'active' => 'admin.price-categories.*'],
        ],
        'Perhitungan' => [
            ['label' => 'Bobot Kriteria', 'icon' => 'bi-bar-chart-steps', 'route' => 'admin.weights.index', 'active' => 'admin.weights.*'],
            ['label' => 'Perhitungan AHP', 'icon' => 'bi-diagram-3', 'route' => 'admin.ahp.index', 'active' => 'admin.ahp.*'],
            ['label' => 'Perhitungan SAW', 'icon' => 'bi-cpu', 'route' => 'admin.saw.index', 'active' => 'admin.saw.*'],
            ['label' => 'Ranking', 'icon' => 'bi-trophy', 'route' => 'admin.ranking.index', 'active' => 'admin.ranking.*'],
        ],
        'Berkas' => [
            ['label' => 'Import & Export', 'icon' => 'bi-file-earmark-spreadsheet', 'route' => 'admin.import.index', 'active' => 'admin.import.*'],
        ],
        'Akun' => [
            ['label' => 'Profil', 'icon' => 'bi-person-gear', 'route' => 'admin.profile.edit', 'active' => 'admin.profile.*'],
        ],
    ];
@endphp

<nav class="retro-nav" aria-label="Navigasi admin">
    <a href="{{ route('admin.dashboard') }}" class="retro-brand">
        <span class="retro-brand-mark" aria-hidden="true"><i class="bi bi-laptop"></i></span>
        <span>
            <span class="retro-brand-name d-block">{{ config('retrotech.name') }}</span>
            <span class="retro-brand-sub d-block">admin console</span>
        </span>
    </a>

    @foreach ($groups as $groupLabel => $items)
        <div class="retro-nav-label">{{ $groupLabel }}</div>
        <ul class="retro-nav-list">
            @foreach ($items as $item)
                <li>
                    @if ($item['route'])
                        <a href="{{ route($item['route']) }}"
                           class="retro-nav-link {{ request()->routeIs($item['active']) ? 'active' : '' }}"
                           @if (request()->routeIs($item['active'])) aria-current="page" @endif>
                            <i class="bi {{ $item['icon'] }}" aria-hidden="true"></i>{{ $item['label'] }}
                        </a>
                    @else
                        <span class="retro-nav-link is-disabled" aria-disabled="true" title="Tersedia pada Fase {{ $item['phase'] }}">
                            <i class="bi {{ $item['icon'] }}" aria-hidden="true"></i>{{ $item['label'] }}
                            <span class="retro-badge">F{{ $item['phase'] }}</span>
                        </span>
                    @endif
                </li>
            @endforeach
        </ul>
    @endforeach
</nav>