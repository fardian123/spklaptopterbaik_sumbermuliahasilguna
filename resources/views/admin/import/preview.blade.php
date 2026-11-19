@extends('layouts.admin')

@section('title', 'Pratinjau Import')

@php
    $s = $analysis['summary'];
    $canCommit = $s['error'] === 0 && ($s['create'] + $s['update']) > 0;
    $badge = ['create' => ['Baru', 'success'], 'update' => ['Perbarui', 'info'], 'skip' => ['Lewati', 'neutral'], 'error' => ['Error', 'danger']];
    $total = count($analysis['rows']);
    $shown = collect($analysis['rows'])->sortBy(fn ($r) => $r['action'] === 'error' ? 0 : 1)->take(300);
@endphp

@section('content')
    <div class="retro-page-head">
        <h2>Pratinjau import</h2>
        <p>Berkas: <span class="mono">{{ $state['name'] }}</span> · kebijakan kode yang sudah ada: <strong>{{ $policyLabel }}</strong>. Belum ada yang disimpan.</p>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-6 col-lg"><x-retro.stat-card label="Total baris" :value="$s['total']" icon="bi-list-ol" /></div>
        <div class="col-6 col-lg"><x-retro.stat-card label="Baru" :value="$s['create']" icon="bi-plus-circle" /></div>
        <div class="col-6 col-lg"><x-retro.stat-card label="Diperbarui" :value="$s['update']" icon="bi-arrow-repeat" /></div>
        <div class="col-6 col-lg"><x-retro.stat-card label="Dilewati" :value="$s['skip']" icon="bi-skip-forward" /></div>
        <div class="col-12 col-lg"><x-retro.stat-card label="Error" :value="$s['error']" icon="bi-exclamation-octagon" /></div>
    </div>

    @if ($s['error'] > 0)
        <div class="retro-alert retro-alert-danger" role="alert">
            <i class="bi bi-exclamation-octagon" aria-hidden="true"></i>
            <div>Ada {{ $s['error'] }} baris bermasalah, jadi import belum bisa disimpan. Perbaiki berkas lalu unggah ulang (semua-atau-tidak-sama-sekali).</div>
        </div>
    @elseif (! $canCommit)
        <div class="retro-alert retro-alert-warning" role="alert">
            <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
            <div>Tidak ada baris baru atau yang akan diperbarui, jadi tidak ada yang perlu disimpan.</div>
        </div>
    @endif

    <x-retro.panel title="Baris berkas" icon="bi-table" :flush="true">
        <div class="table-responsive table-scroll">
            <table class="table table-retro">
                <thead><tr><th scope="col">Baris</th><th scope="col">Kode</th><th scope="col">Aksi</th><th scope="col">Keterangan</th></tr></thead>
                <tbody>
                    @foreach ($shown as $row)
                        <tr>
                            <td class="mono">{{ $row['line'] }}</td>
                            <td class="mono fw-bold">{{ $row['code'] }}</td>
                            <td><x-retro.badge :tone="$badge[$row['action']][1]">{{ $badge[$row['action']][0] }}</x-retro.badge></td>
                            <td class="small">
                                @if ($row['errors'])
                                    <ul class="mb-0 ps-3">@foreach ($row['errors'] as $message)<li>{{ $message }}</li>@endforeach</ul>
                                @elseif ($row['action'] === 'skip')
                                    Kode sudah ada; dilewati.
                                @elseif ($row['action'] === 'update')
                                    Akan memperbarui alternatif yang sudah ada.
                                @else
                                    Akan ditambahkan.
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if ($total > 300)
            <p class="small text-muted-rt p-3 mb-0">Menampilkan 300 dari {{ $total }} baris (baris error ditampilkan lebih dulu).</p>
        @endif
    </x-retro.panel>

    <div class="d-flex flex-wrap gap-2 mt-4">
        <form method="POST" action="{{ route('admin.import.confirm') }}" data-retro-loading>
            @csrf
            <button type="submit" class="btn btn-retro btn-retro-teal" data-loading-text="Menyimpan..." @disabled(! $canCommit)>
                <i class="bi bi-check2-circle me-1" aria-hidden="true"></i> Simpan import
            </button>
        </form>
        <form method="POST" action="{{ route('admin.import.cancel') }}">
            @csrf
            <button type="submit" class="btn btn-retro btn-retro-ghost">Batal</button>
        </form>
    </div>
@endsection