@extends('layouts.admin')

@section('title', 'Hasil AHP #'.$calculation->id)

@php
    $crit = $calculation->criteria;
    $n = count($crit);
    $m = $calculation->matrix;
    $s = $calculation->steps;
    $ranks = $calculation->weights->keyBy('criterion_id');
    $f = fn ($v, $d = 4) => number_format((float) $v, $d, ',', '.');
@endphp

@section('content')
    <div class="retro-page-head d-flex flex-wrap justify-content-between align-items-end gap-2">
        <div>
            <h2>Hasil AHP #{{ $calculation->id }}</h2>
            <p>{{ $calculation->created_at->format('d/m/Y H:i') }} oleh {{ $calculation->user?->name ?? 'sistem' }} · {{ $n }} kriteria</p>
        </div>
        <a href="{{ route('admin.ahp.index') }}" class="btn btn-retro btn-retro-ghost">Kembali</a>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-6 col-lg"><x-retro.stat-card label="Lambda max" :value="$f($calculation->lambda_max)" icon="bi-activity" /></div>
        <div class="col-6 col-lg"><x-retro.stat-card label="CI" :value="$f($calculation->ci)" icon="bi-rulers" /></div>
        <div class="col-6 col-lg"><x-retro.stat-card label="RI (n = {{ $n }})" :value="$f($calculation->ri, 2)" icon="bi-table" /></div>
        <div class="col-6 col-lg"><x-retro.stat-card label="CR" :value="$f($calculation->cr)" icon="bi-percent" /></div>
        <div class="col-12 col-lg"><x-retro.stat-card label="Status" :value="$calculation->is_consistent ? 'Konsisten' : 'Tidak konsisten'" :icon="$calculation->is_consistent ? 'bi-check2-circle' : 'bi-x-octagon'" hint="Batas CR 0,10" /></div>
    </div>

    <x-retro.panel title="Terapkan sebagai bobot aktif" icon="bi-check2-circle" class="mb-4">
        @if ($blockReason)
            <div class="retro-alert retro-alert-warning mb-0" role="alert">
                <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
                <div>{{ $blockReason }}</div>
            </div>
        @else
            <p class="mb-3">Bobot di bawah akan menggantikan bobot aktif saat ini. Perhitungan lain tidak berubah sampai Anda menjalankannya ulang.</p>
            <form method="POST" action="{{ route('admin.ahp.apply', $calculation) }}"
                  data-confirm="Terapkan bobot hasil AHP #{{ $calculation->id }} sebagai bobot aktif?">
                @csrf
                <button type="submit" class="btn btn-retro btn-retro-teal"><i class="bi bi-check2-circle me-1" aria-hidden="true"></i> Terapkan bobot AHP</button>
            </form>
        @endif
    </x-retro.panel>

    <x-retro.panel title="1. Matriks perbandingan berpasangan" icon="bi-grid-3x3" class="mb-4" :flush="true">
        <div class="table-responsive">
            <table class="table table-retro ahp-matrix">
                <thead><tr><th scope="col">Kriteria</th>@foreach ($crit as $c)<th scope="col" class="mono">{{ $c['code'] }}</th>@endforeach</tr></thead>
                <tbody>
                    @for ($i = 0; $i < $n; $i++)
                        <tr>
                            <th scope="row"><span class="mono">{{ $crit[$i]['code'] }}</span><small class="d-block text-muted-rt">{{ $crit[$i]['name'] }}</small></th>
                            @for ($j = 0; $j < $n; $j++)
                                <td class="mono {{ $i === $j ? 'ahp-diagonal' : '' }}">{{ \App\Services\Ahp\SaatyScale::format((float) $m[$i][$j]) }}</td>
                            @endfor
                        </tr>
                    @endfor
                </tbody>
                <tfoot>
                    <tr><th scope="row">Jumlah kolom</th>@for ($j = 0; $j < $n; $j++)<td class="mono">{{ $f($s['column_sums'][$j]) }}</td>@endfor</tr>
                </tfoot>
            </table>
        </div>
    </x-retro.panel>

    <x-retro.panel title="2. Normalisasi dan bobot prioritas" icon="bi-bar-chart-steps" class="mb-4" :flush="true">
        <div class="table-responsive">
            <table class="table table-retro ahp-matrix">
                <thead>
                    <tr><th scope="col">Kriteria</th>@foreach ($crit as $c)<th scope="col" class="mono">{{ $c['code'] }}</th>@endforeach<th scope="col">Bobot</th><th scope="col">Peringkat</th></tr>
                </thead>
                <tbody>
                    @for ($i = 0; $i < $n; $i++)
                        <tr>
                            <th scope="row"><span class="mono">{{ $crit[$i]['code'] }}</span><small class="d-block text-muted-rt">{{ $crit[$i]['name'] }}</small></th>
                            @for ($j = 0; $j < $n; $j++)
                                <td class="mono">{{ $f($s['normalized'][$i][$j]) }}</td>
                            @endfor
                            <td class="mono fw-bold">{{ $f($s['weights'][$i], 6) }}</td>
                            <td class="mono">{{ $ranks->get($crit[$i]['id'])?->rank }}</td>
                        </tr>
                    @endfor
                </tbody>
                <tfoot><tr><th scope="row" colspan="{{ $n + 1 }}">Jumlah bobot</th><td class="mono fw-bold">{{ $f(array_sum($s['weights']), 6) }}</td><td></td></tr></tfoot>
            </table>
        </div>
    </x-retro.panel>

    <x-retro.panel title="3. Uji konsistensi" icon="bi-shield-check" :flush="true">
        <div class="table-responsive">
            <table class="table table-retro">
                <thead><tr><th scope="col">Kriteria</th><th scope="col">Weighted sum vector</th><th scope="col">Consistency vector</th></tr></thead>
                <tbody>
                    @for ($i = 0; $i < $n; $i++)
                        <tr>
                            <td><span class="mono fw-bold">{{ $crit[$i]['code'] }}</span></td>
                            <td class="mono">{{ $f($s['weighted_sum'][$i], 6) }}</td>
                            <td class="mono">{{ $f($s['consistency_vector'][$i], 6) }}</td>
                        </tr>
                    @endfor
                </tbody>
            </table>
        </div>
        <p class="small text-muted-rt p-3 mb-0">
            Lambda max = rata-rata consistency vector. CI = (lambda max − n) / (n − 1). CR = CI / RI. Konsisten bila CR ≤ 0,10; untuk n = 1 dan 2, RI = 0 sehingga otomatis konsisten.
        </p>
    </x-retro.panel>
@endsection