@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')
    <div class="retro-page-head">
        <h2>Halo, {{ $user->name }}</h2>
        <p>Ringkasan sistem SPK Pemilihan Laptop PT. SUMBERMULIA HASILGUNA. Angka diambil langsung dari database.</p>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-12 col-md-6 col-xl-4">
            <x-retro.stat-card label="Total alternatif" icon="bi-laptop"
                :value="$summary['total_alternatif']"
                :hint="$summary['total_alternatif'] === null ? 'Modul tersedia pada Fase 3' : null" />
        </div>
        <div class="col-12 col-md-6 col-xl-4">
            <x-retro.stat-card label="Total vendor" icon="bi-building"
                :value="$summary['total_vendor']"
                :hint="$summary['total_vendor'] === null ? 'Modul tersedia pada Fase 3' : null" />
        </div>
        <div class="col-12 col-md-6 col-xl-4">
            <x-retro.stat-card label="Kriteria aktif" icon="bi-sliders"
                :value="$summary['kriteria_aktif']"
                :hint="$summary['kriteria_aktif'] === null ? 'Modul tersedia pada Fase 3' : null" />
        </div>
    </div>

    <div class="row g-4">
        <div class="col-12 col-xl-5">
            <x-retro.panel title="Status perhitungan" icon="bi-cpu">
                <ul class="list-unstyled mb-0 d-grid gap-3">
                    <li class="d-flex align-items-center justify-content-between gap-2">
                        <span><i class="bi bi-diagram-3 me-2" aria-hidden="true"></i>Perhitungan AHP</span>
                        <x-retro.badge tone="neutral">Belum tersedia · Fase 4</x-retro.badge>
                    </li>
                    <li class="d-flex align-items-center justify-content-between gap-2">
                        <span><i class="bi bi-bar-chart-steps me-2" aria-hidden="true"></i>Bobot aktif</span>
                        <x-retro.badge tone="neutral">Belum tersedia · Fase 4</x-retro.badge>
                    </li>
                    <li class="d-flex align-items-center justify-content-between gap-2">
                        <span><i class="bi bi-trophy me-2" aria-hidden="true"></i>Perhitungan SAW</span>
                        <x-retro.badge tone="neutral">Belum tersedia · Fase 5</x-retro.badge>
                    </li>
                </ul>
            </x-retro.panel>
        </div>

        <div class="col-12 col-xl-7">
            <x-retro.panel title="Aktivitas terbaru" icon="bi-terminal" :flush="true">
                @if ($activities->isEmpty())
                    <div class="retro-empty">
                        <i class="bi bi-inbox" aria-hidden="true"></i>
                        Belum ada aktivitas tercatat.
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table table-retro">
                            <thead>
                                <tr>
                                    <th scope="col">Waktu</th>
                                    <th scope="col">Aktivitas</th>
                                    <th scope="col">Pengguna</th>
                                    <th scope="col">IP</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($activities as $log)
                                    <tr>
                                        <td class="mono text-nowrap">{{ $log->created_at->timezone(config('retrotech.timezone'))->format('d/m/Y H:i') }}</td>
                                        <td>
                                            <x-retro.badge :tone="$log->tone">{{ $log->label }}</x-retro.badge>
                                        </td>
                                        <td>{{ $log->user?->name ?? '—' }}</td>
                                        <td class="mono">{{ $log->ip_address ?? '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-retro.panel>
        </div>
    </div>
@endsection