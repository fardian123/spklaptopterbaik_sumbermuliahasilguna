@extends('layouts.admin')

@section('title', 'Import & Export')

@section('content')
    <div class="retro-page-head">
        <h2>Import &amp; export</h2>
        <p>Impor alternatif dari CSV atau XLSX (dengan pratinjau sebelum disimpan) dan ekspor data untuk cadangan atau analisis.</p>
    </div>

    @if ($hasPending)
        <div class="retro-alert retro-alert-info" role="status">
            <i class="bi bi-hourglass-split" aria-hidden="true"></i>
            <div>Ada berkas import yang menunggu konfirmasi. <a href="{{ route('admin.import.preview') }}">Lanjutkan ke pratinjau</a>. Mengunggah berkas baru akan menggantikannya.</div>
        </div>
    @endif

    <div class="row g-4">
        <div class="col-12 col-xl-7">
            <x-retro.panel title="Import alternatif" icon="bi-upload">
                <form method="POST" action="{{ route('admin.import.upload') }}" enctype="multipart/form-data" novalidate data-retro-loading>
                    @csrf

                    <div class="mb-3">
                        <label for="file" class="form-label">Berkas (CSV atau XLSX, maksimal 2 MB dan 1000 baris) <span aria-hidden="true">*</span></label>
                        <input id="file" type="file" name="file" accept=".csv,.txt,.xlsx" required
                               class="form-control @error('file') is-invalid @enderror">
                        @error('file')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    <fieldset class="mb-3">
                        <legend class="form-label">Jika kode alternatif sudah ada di database</legend>
                        @foreach ([
                            'reject' => 'Seluruh import ditolak bila ada kode yang sudah ada. Paling aman.',
                            'skip' => 'Baris dengan kode yang sudah ada dilewati; baris baru tetap ditambahkan.',
                            'update' => 'Baris dengan kode yang sudah ada memperbarui data alternatif itu. Sel kosong pada kolom opsional tidak mengubah isinya.',
                        ] as $value => $description)
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="radio" name="policy" id="policy-{{ $value }}" value="{{ $value }}" @checked(old('policy', 'reject') === $value)>
                                <label class="form-check-label" for="policy-{{ $value }}"><strong>{{ $policies[$value] }}</strong><span class="d-block small text-muted-rt">{{ $description }}</span></label>
                            </div>
                        @endforeach
                        @error('policy')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </fieldset>

                    <button type="submit" class="btn btn-retro btn-retro-teal" data-loading-text="Memeriksa berkas...">
                        <i class="bi bi-search me-1" aria-hidden="true"></i> Periksa &amp; pratinjau
                    </button>
                    <p class="small text-muted-rt mt-3 mb-0">Tidak ada yang disimpan sebelum Anda mengonfirmasi di halaman pratinjau. SKU yang dipakai kode lain, serta kode atau SKU ganda dalam berkas, selalu menjadi error.</p>
                </form>
            </x-retro.panel>

            <x-retro.panel title="Panduan kolom" icon="bi-info-circle" class="mt-4" :flush="true">
                <div class="table-responsive">
                    <table class="table table-retro">
                        <thead><tr><th scope="col">Kolom</th><th scope="col">Wajib</th><th scope="col">Nama lain yang dikenali</th></tr></thead>
                        <tbody>
                            @foreach ($columns as $field => [$label, $required, $aliases])
                                <tr>
                                    <td class="fw-bold">{{ $label }}</td>
                                    <td>{{ $required ? 'Ya' : 'Tidak' }}</td>
                                    <td class="small mono">{{ implode(', ', $aliases) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="p-3 small">
                    <p class="mb-1"><strong>Segmen target</strong> (ejaan harus sama):</p>
                    <ul class="mb-2 ps-3">@foreach ($segments as $segment)<li>{{ $segment }}</li>@endforeach</ul>
                    <p class="mb-1"><strong>Kategori harga</strong>:</p>
                    <ul class="mb-0 ps-3">@foreach ($categories as $category)<li class="mono">{{ $category }}</li>@endforeach</ul>
                </div>
            </x-retro.panel>
        </div>

        <div class="col-12 col-xl-5">
            <x-retro.panel title="Template" icon="bi-file-earmark-arrow-down">
                <p class="small">Template berisi header kolom (tanpa contoh data). Versi XLSX memiliki lembar "Petunjuk".</p>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('admin.import.template', 'csv') }}" class="btn btn-retro btn-retro-ghost"><i class="bi bi-filetype-csv me-1" aria-hidden="true"></i> Template CSV</a>
                    <a href="{{ route('admin.import.template', 'xlsx') }}" class="btn btn-retro btn-retro-ghost"><i class="bi bi-file-earmark-excel me-1" aria-hidden="true"></i> Template XLSX</a>
                </div>
            </x-retro.panel>

            <x-retro.panel title="Export" icon="bi-download" class="mt-4">
                <p class="small mb-2"><strong>Data alternatif</strong> (kolom sama dengan template, termasuk SKU, sehingga bisa diimpor kembali):</p>
                <div class="d-flex flex-wrap gap-2 mb-3">
                    <a href="{{ route('admin.export.alternatives', 'csv') }}" class="btn btn-retro btn-retro-teal"><i class="bi bi-filetype-csv me-1" aria-hidden="true"></i> CSV</a>
                    <a href="{{ route('admin.export.alternatives', 'xlsx') }}" class="btn btn-retro btn-retro-teal"><i class="bi bi-file-earmark-excel me-1" aria-hidden="true"></i> XLSX</a>
                </div>
                <p class="small mb-2"><strong>Ranking</strong> (hasil SAW terbaru, beserta status Terbaru/Kedaluwarsa):</p>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('admin.export.ranking', 'csv') }}" class="btn btn-retro btn-retro-teal"><i class="bi bi-filetype-csv me-1" aria-hidden="true"></i> CSV</a>
                    <a href="{{ route('admin.export.ranking', 'xlsx') }}" class="btn btn-retro btn-retro-teal"><i class="bi bi-file-earmark-excel me-1" aria-hidden="true"></i> XLSX</a>
                </div>
                <p class="small text-muted-rt mt-3 mb-0">CSV memakai pemisah titik koma dan UTF-8 agar terbuka benar di Excel. Pengimpor mengenali titik koma maupun koma.</p>
            </x-retro.panel>
        </div>
    </div>
@endsection