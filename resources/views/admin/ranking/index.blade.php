@extends('layouts.admin')

@section('title', 'Ranking')

@php
    [$stateLabel, $stateTone] = $state ? \App\Models\SawRun::stateBadge($state) : [null, null];
@endphp

@section('content')
    <div class="retro-page-head d-flex flex-wrap justify-content-between align-items-end gap-2">
        <div>
            <h2>Ranking alternatif</h2>
            <p>Peringkat global dari satu perhitungan SAW. Peringkat segmen dihitung dari skor global yang sama (tidak dinormalisasi ulang).</p>
        </div>
        <a href="{{ route('admin.saw.index') }}" class="btn btn-retro btn-retro-ghost"><i class="bi bi-cpu me-1" aria-hidden="true"></i> Perhitungan SAW</a>
    </div>

    @if (! $run)
        <x-retro.panel title="Ranking" icon="bi-trophy">
            <div class="retro-empty">
                <i class="bi bi-inbox" aria-hidden="true"></i>
                Belum ada hasil perhitungan SAW.
                <div class="mt-2"><a href="{{ route('admin.saw.index') }}">Jalankan perhitungan SAW</a></div>
            </div>
        </x-retro.panel>
    @else
        <p class="mb-3">
            Sumber: hasil SAW #{{ $run->id }}, {{ $run->created_at->format('d/m/Y H:i') }}
            <x-retro.badge :tone="$stateTone">{{ $stateLabel }}</x-retro.badge>
        </p>

        @if ($state === 'stale')
            <div class="retro-alert retro-alert-warning" role="alert">
                <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
                <div>Ranking ini dihitung dari bobot atau data yang sudah berubah. <a href="{{ route('admin.saw.index') }}">Jalankan ulang SAW</a> agar sesuai data sekarang.</div>
            </div>
        @endif

        <x-retro.panel title="Filter" icon="bi-funnel" class="mb-4">
            <form method="GET" action="{{ route('admin.ranking.index') }}" class="row g-3 retro-filter">
                <div class="col-12 col-lg-4">
                    <label for="q" class="form-label">Cari</label>
                    <input id="q" type="search" name="q" class="form-control" value="{{ $filters['q'] }}" placeholder="Kode, vendor, nama">
                </div>
                <div class="col-6 col-lg-3">
                    <label for="vendor" class="form-label">Vendor</label>
                    <select id="vendor" name="vendor" class="form-select">
                        <option value="">Semua</option>
                        @foreach ($vendors as $vendor)
                            <option value="{{ $vendor }}" @selected($filters['vendor'] === $vendor)>{{ $vendor }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-lg-3">
                    <label for="segment" class="form-label">Segmen</label>
                    <select id="segment" name="segment" class="form-select">
                        <option value="">Semua</option>
                        @foreach ($segments as $segment)
                            <option value="{{ $segment->value }}" @selected($filters['segment'] === $segment->value)>{{ $segment->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-lg-2 d-flex align-items-end gap-2">
                    <button type="submit" class="btn btn-retro btn-retro-teal flex-grow-1"><i class="bi bi-search" aria-hidden="true"></i> Terapkan</button>
                    <a href="{{ route('admin.ranking.index') }}" class="btn btn-retro btn-retro-ghost" aria-label="Reset filter"><i class="bi bi-x-lg" aria-hidden="true"></i></a>
                </div>
            </form>
        </x-retro.panel>

        <x-retro.panel title="Daftar ranking ({{ $results->count() }})" icon="bi-trophy" :flush="true">
            @if ($results->isEmpty())
                <div class="retro-empty"><i class="bi bi-inbox" aria-hidden="true"></i> Tidak ada alternatif yang cocok dengan filter.</div>
            @else
                <div class="table-responsive table-scroll">
                    <table class="table table-retro">
                        <thead>
                            <tr>
                                <th scope="col">Rank global</th><th scope="col">Rank segmen</th><th scope="col">Kode</th><th scope="col">Produk</th>
                                <th scope="col">Segmen</th><th scope="col">Kategori harga</th><th scope="col" class="text-end">Skor</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($results as $r)
                                <tr>
                                    <td class="mono fw-bold">{{ $r->rank }}</td>
                                    <td class="mono">{{ $segmentRanks[$r->id] ?? '—' }}</td>
                                    <td class="mono">
                                        @if ($r->alternative_id)
                                            <a href="{{ route('admin.alternatives.show', $r->alternative_id) }}">{{ $r->alternative_code }}</a>
                                        @else
                                            {{ $r->alternative_code }} <x-retro.badge tone="neutral">dihapus</x-retro.badge>
                                        @endif
                                        @if ($r->needs_review)<x-retro.badge tone="warning" icon="bi-flag">ditinjau</x-retro.badge>@endif
                                    </td>
                                    <td class="cell-title">{{ $r->vendor }} · {{ $r->product_title }}</td>
                                    <td>@if ($r->segment())<x-retro.badge :tone="$r->segment()->tone()">{{ $r->segment()->label() }}</x-retro.badge>@else{{ $r->target_segment }}@endif</td>
                                    <td class="small">{{ $r->price_category }}</td>
                                    <td class="mono text-end fw-bold">{{ number_format($r->score, 4, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-retro.panel>
    @endif
@endsection