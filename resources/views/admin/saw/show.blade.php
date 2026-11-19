@extends('layouts.admin')

@section('title', 'Hasil SAW #'.$run->id)

@php
    [$stateLabel, $stateTone] = \App\Models\SawRun::stateBadge($state);
    $criteria = $run->criteria;
    $f = fn ($v, $d = 4) => number_format((float) $v, $d, ',', '.');
@endphp

@section('content')
    <div class="retro-page-head d-flex flex-wrap justify-content-between align-items-end gap-2">
        <div>
            <h2>Hasil SAW #{{ $run->id }} <x-retro.badge :tone="$stateTone">{{ $stateLabel }}</x-retro.badge></h2>
            <p>{{ $run->created_at->format('d/m/Y H:i') }} oleh {{ $run->user?->name ?? 'sistem' }} · {{ $run->alternatives_count }} alternatif dihitung, {{ $run->excluded_count }} dikecualikan</p>
        </div>
        <a href="{{ route('admin.saw.index') }}" class="btn btn-retro btn-retro-ghost">Kembali</a>
    </div>

    @if ($state === 'stale')
        <div class="retro-alert retro-alert-warning" role="alert">
            <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
            <div>Hasil ini dihitung dari bobot atau data yang sudah berubah. Isi di bawah tetap apa adanya (snapshot), tetapi tidak sesuai data sekarang.</div>
        </div>
    @endif

    <x-retro.panel title="Kriteria dan bobot saat dihitung" icon="bi-sliders" class="mb-4" :flush="true">
        <div class="table-responsive">
            <table class="table table-retro">
                <thead><tr><th scope="col">Kriteria</th><th scope="col">Tipe</th><th scope="col" class="text-end">Bobot</th><th scope="col" class="text-end">Maks</th><th scope="col" class="text-end">Min</th></tr></thead>
                <tbody>
                    @foreach ($criteria as $c)
                        <tr>
                            <td><span class="mono fw-bold">{{ $c['code'] }}</span><div class="small text-muted-rt">{{ $c['name'] }}</div></td>
                            <td><x-retro.badge :tone="$c['type'] === 'benefit' ? 'success' : 'warning'">{{ $c['type'] === 'benefit' ? 'Benefit' : 'Cost' }}</x-retro.badge></td>
                            <td class="mono text-end">{{ $f($c['weight'], 4) }}</td>
                            <td class="mono text-end">{{ $f($c['max'], 2) }}</td>
                            <td class="mono text-end">{{ $f($c['min'], 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-retro.panel>

    @if (! empty($run->excluded))
        <x-retro.panel title="Alternatif aktif yang dikecualikan" icon="bi-exclamation-triangle" class="mb-4" :flush="true">
            <div class="table-responsive">
                <table class="table table-retro">
                    <thead><tr><th scope="col">Kode</th><th scope="col">Produk</th><th scope="col">Nilai belum ada</th></tr></thead>
                    <tbody>
                        @foreach ($run->excluded as $row)
                            <tr><td class="mono fw-bold">{{ $row['code'] }}</td><td>{{ $row['vendor'] }} · {{ $row['product_title'] }}</td><td class="mono">{{ implode(', ', $row['missing']) }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-retro.panel>
    @endif

    <x-retro.panel title="1. Matriks keputusan (x)" icon="bi-grid-3x3" class="mb-4" :flush="true">
        <div class="table-responsive table-scroll">
            <table class="table table-retro">
                <thead><tr><th scope="col">Kode</th>@foreach ($criteria as $c)<th scope="col" class="mono text-end">{{ $c['code'] }}</th>@endforeach</tr></thead>
                <tbody>
                    @foreach ($results as $r)
                        @php $d = $r->details->keyBy('criterion_id'); @endphp
                        <tr>
                            <td class="mono fw-bold">{{ $r->alternative_code }}</td>
                            @foreach ($criteria as $c)<td class="mono text-end">{{ $f($d[$c['id']]->value ?? 0, 2) }}</td>@endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-retro.panel>

    <x-retro.panel title="2. Matriks ternormalisasi (r)" icon="bi-arrows-collapse" class="mb-4" :flush="true">
        <div class="table-responsive table-scroll">
            <table class="table table-retro">
                <thead><tr><th scope="col">Kode</th>@foreach ($criteria as $c)<th scope="col" class="mono text-end">{{ $c['code'] }}</th>@endforeach</tr></thead>
                <tbody>
                    @foreach ($results as $r)
                        @php $d = $r->details->keyBy('criterion_id'); @endphp
                        <tr>
                            <td class="mono fw-bold">{{ $r->alternative_code }}</td>
                            @foreach ($criteria as $c)<td class="mono text-end">{{ $f($d[$c['id']]->normalized ?? 0, 4) }}</td>@endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-retro.panel>

    <x-retro.panel title="3. Skor preferensi (V) dan peringkat global" icon="bi-trophy" :flush="true">
        <div class="table-responsive table-scroll">
            <table class="table table-retro">
                <thead>
                    <tr><th scope="col">Rank</th><th scope="col">Kode</th><th scope="col">Produk</th><th scope="col">Segmen</th>@foreach ($criteria as $c)<th scope="col" class="mono text-end">w×r {{ $c['code'] }}</th>@endforeach<th scope="col" class="text-end">Skor V</th></tr>
                </thead>
                <tbody>
                    @foreach ($results as $r)
                        @php $d = $r->details->keyBy('criterion_id'); @endphp
                        <tr>
                            <td class="mono fw-bold">{{ $r->rank }}</td>
                            <td class="mono">{{ $r->alternative_code }}@if ($r->needs_review) <x-retro.badge tone="warning" icon="bi-flag">ditinjau</x-retro.badge>@endif</td>
                            <td class="cell-title">{{ $r->vendor }} · {{ $r->product_title }}</td>
                            <td>@if ($r->segment())<x-retro.badge :tone="$r->segment()->tone()">{{ $r->segment()->label() }}</x-retro.badge>@else{{ $r->target_segment }}@endif</td>
                            @foreach ($criteria as $c)<td class="mono text-end">{{ $f($d[$c['id']]->weighted ?? 0, 4) }}</td>@endforeach
                            <td class="mono text-end fw-bold">{{ $f($r->score, 6) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="small text-muted-rt p-3 mb-0">
            Benefit: r = x / maks. Cost: r = min / x. V = jumlah (w × r). Skor sama berperingkat sama (1, 1, 3).
        </p>
    </x-retro.panel>
@endsection