@extends('layouts.admin')

@section('title', 'Perhitungan SAW')

@php
    $problems = $prep['problems'];
    $ready = $problems === [];
    [$stateLabel, $stateTone] = $state ? \App\Models\SawRun::stateBadge($state) : [null, null];
@endphp

@section('content')
    <div class="retro-page-head d-flex flex-wrap justify-content-between align-items-end gap-2">
        <div>
            <h2>Perhitungan SAW</h2>
            <p>Satu perhitungan global atas semua alternatif aktif yang nilainya lengkap, memakai bobot aktif. Setiap hasil disimpan sebagai snapshot.</p>
        </div>
        <a href="{{ route('admin.ranking.index') }}" class="btn btn-retro btn-retro-ghost"><i class="bi bi-trophy me-1" aria-hidden="true"></i> Lihat ranking</a>
    </div>

    <div class="row g-4">
        <div class="col-12 col-xl-5">
            <x-retro.panel title="Status" icon="bi-cpu">
                @if (! $latest)
                    <p class="mb-3"><x-retro.badge tone="neutral">Belum pernah dihitung</x-retro.badge></p>
                @else
                    <p class="mb-2">
                        Hasil terakhir: #{{ $latest->id }}
                        <x-retro.badge :tone="$stateTone">{{ $stateLabel }}</x-retro.badge>
                    </p>
                    <p class="small text-muted-rt mb-3">{{ $latest->created_at->format('d/m/Y H:i') }} · {{ $latest->alternatives_count }} alternatif dihitung</p>
                    @if ($state === 'stale')
                        <div class="retro-alert retro-alert-warning" role="alert">
                            <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
                            <div>Bobot, kriteria, atau data alternatif berubah sejak perhitungan terakhir. Jalankan ulang agar ranking sesuai data sekarang.</div>
                        </div>
                    @endif
                @endif

                @unless ($ready)
                    <div class="retro-alert retro-alert-danger" role="alert">
                        <i class="bi bi-exclamation-octagon" aria-hidden="true"></i>
                        <div>
                            SAW belum bisa dijalankan:
                            <ul class="mb-0 ps-3">
                                @foreach ($problems as $problem)
                                    <li>{{ $problem }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                @endunless

                <form method="POST" action="{{ route('admin.saw.run') }}" data-retro-loading>
                    @csrf
                    <button type="submit" class="btn btn-retro btn-retro-teal" data-loading-text="Menghitung..." @disabled(! $ready)>
                        <i class="bi bi-play-fill me-1" aria-hidden="true"></i> Jalankan perhitungan SAW
                    </button>
                </form>
            </x-retro.panel>

            <x-retro.panel title="Masukan perhitungan" icon="bi-list-check" class="mt-4" :flush="true">
                <dl class="retro-kv p-3 mb-0">
                    <dt>Kriteria aktif</dt><dd class="mono">{{ $prep['criteria']->count() }}</dd>
                    <dt>Bobot aktif</dt>
                    <dd>
                        @if ($prep['set'])
                            {{ $prep['set']->source_label }}, {{ $prep['set']->created_at->format('d/m/Y H:i') }}
                        @else
                            —
                        @endif
                    </dd>
                    <dt>Alternatif aktif</dt><dd class="mono">{{ $prep['alternatives']->count() }}</dd>
                    <dt>Ikut dihitung</dt><dd class="mono">{{ $prep['included']->count() }}</dd>
                    <dt>Dikecualikan</dt><dd class="mono">{{ count($prep['excluded']) }}</dd>
                </dl>

                @if ($prep['excluded'] !== [])
                    <div class="px-3 pb-3">
                        <p class="small mb-2">Alternatif aktif berikut dikecualikan karena nilai kriterianya belum lengkap:</p>
                        <ul class="small mb-0 ps-3">
                            @foreach (array_slice($prep['excluded'], 0, 10) as $row)
                                <li>
                                    <a href="{{ route('admin.alternatives.show', $row['alternative']) }}" class="mono">{{ $row['alternative']->code }}</a>
                                    (belum ada: {{ implode(', ', $row['missing']) }})
                                </li>
                            @endforeach
                        </ul>
                        @if (count($prep['excluded']) > 10)
                            <p class="small text-muted-rt mt-2 mb-0">dan {{ count($prep['excluded']) - 10 }} lainnya.</p>
                        @endif
                    </div>
                @endif
            </x-retro.panel>
        </div>

        <div class="col-12 col-xl-7">
            <x-retro.panel title="Riwayat perhitungan" icon="bi-clock-history" :flush="true">
                @if ($history->isEmpty())
                    <div class="retro-empty"><i class="bi bi-inbox" aria-hidden="true"></i> Belum ada perhitungan SAW.</div>
                @else
                    <div class="table-responsive">
                        <table class="table table-retro">
                            <thead>
                                <tr><th scope="col">#</th><th scope="col">Waktu</th><th scope="col">Dihitung</th><th scope="col">Dikecualikan</th><th scope="col">Oleh</th><th scope="col">Status</th><th scope="col" class="text-end">Aksi</th></tr>
                            </thead>
                            <tbody>
                                @foreach ($history as $row)
                                    @php
                                        $rowState = $row->id === $latestId ? $state : 'archive';
                                        [$rowLabel, $rowTone] = \App\Models\SawRun::stateBadge($rowState);
                                    @endphp
                                    <tr>
                                        <td class="mono">{{ $row->id }}</td>
                                        <td class="mono text-nowrap">{{ $row->created_at->format('d/m/Y H:i') }}</td>
                                        <td class="mono">{{ $row->alternatives_count }}</td>
                                        <td class="mono">{{ $row->excluded_count }}</td>
                                        <td>{{ $row->user?->name ?? 'sistem' }}</td>
                                        <td><x-retro.badge :tone="$rowTone">{{ $rowLabel }}</x-retro.badge></td>
                                        <td class="text-end"><a href="{{ route('admin.saw.show', $row) }}" class="btn btn-retro btn-retro-ghost btn-sm" aria-label="Lihat SAW {{ $row->id }}"><i class="bi bi-eye" aria-hidden="true"></i></a></td>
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