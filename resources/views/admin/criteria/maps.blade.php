@extends('layouts.admin')

@section('title', 'Pemetaan Nilai')

@section('content')
    <div class="retro-page-head">
        <h2>Pemetaan nilai {{ $criterion->code }} · {{ $criterion->name }}</h2>
        <p>
            @if ($kind === 'exact')
                Teks atribut <strong>{{ $criterion->source_attribute->label() }}</strong> dicocokkan persis (huruf besar/kecil dan spasi diabaikan) ke skor.
            @else
                Angka atribut <strong>{{ $criterion->source_attribute->label() }}</strong> memakai skor dari ambang minimum tertinggi yang terpenuhi (nilai ≥ ambang).
            @endif
        </p>
    </div>

    @if ($unmapped->isNotEmpty())
        <div class="retro-alert retro-alert-warning" role="alert">
            <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
            <div>
                Ada nilai pada data alternatif yang <strong>belum punya pemetaan</strong>, sehingga nilai kriterianya kosong dan alternatif itu belum lengkap:
                <ul class="mb-0 mt-1">
                    @foreach ($unmapped as $raw)
                        <li class="mono">{{ $raw }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    <x-retro.panel title="Aturan pemetaan" icon="bi-diagram-2" :flush="true">
        <div class="table-responsive">
            <table class="table table-retro">
                <thead>
                    <tr>
                        <th scope="col">{{ $kind === 'exact' ? 'Teks atribut' : 'Nilai minimum (≥)' }}</th>
                        <th scope="col">Skor</th>
                        <th scope="col">Catatan</th>
                        <th scope="col" class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($maps as $map)
                        <tr>
                            <td>
                                @if ($kind === 'exact')
                                    <input form="upd-{{ $map->id }}" type="text" name="match_text" maxlength="150" required
                                           class="form-control" value="{{ $map->match_text }}" aria-label="Teks atribut">
                                @else
                                    <input form="upd-{{ $map->id }}" type="number" name="match_number" min="0" step="any" required
                                           class="form-control" value="{{ $map->match_number + 0 }}" aria-label="Nilai minimum">
                                @endif
                            </td>
                            <td><input form="upd-{{ $map->id }}" type="number" name="score" min="0" step="any" required
                                       class="form-control" value="{{ $map->score + 0 }}" aria-label="Skor"></td>
                            <td><input form="upd-{{ $map->id }}" type="text" name="note" maxlength="255"
                                       class="form-control" value="{{ $map->note }}" aria-label="Catatan"></td>
                            <td class="text-end text-nowrap">
                                <form id="upd-{{ $map->id }}" method="POST" class="d-inline"
                                      action="{{ route('admin.criteria.maps.update', [$criterion, $map]) }}">
                                    @csrf @method('PUT')
                                    <button type="submit" class="btn btn-retro btn-retro-teal btn-sm"><i class="bi bi-save" aria-hidden="true"></i> Simpan</button>
                                </form>
                                <form method="POST" class="d-inline" data-confirm="Hapus aturan ini?"
                                      action="{{ route('admin.criteria.maps.destroy', [$criterion, $map]) }}">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-retro btn-retro-orange btn-sm"><i class="bi bi-trash" aria-hidden="true"></i> Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4"><div class="retro-empty mb-0">Belum ada aturan pemetaan.</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-retro.panel>

    @if ($errors->any())
        <div class="retro-alert retro-alert-danger mt-4" role="alert">
            <i class="bi bi-exclamation-octagon" aria-hidden="true"></i>
            <div>
                <ul class="mb-0 ps-3">
                    @foreach ($errors->all() as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    <x-retro.panel title="Tambah aturan" icon="bi-plus-square" class="mt-4">
        <form method="POST" action="{{ route('admin.criteria.maps.store', $criterion) }}" class="row g-3 align-items-end" novalidate data-retro-loading>
            @csrf
            <div class="col-md-4">
                @if ($kind === 'exact')
                    <label for="new-match" class="form-label">Teks atribut</label>
                    <input id="new-match" type="text" name="match_text" maxlength="150" required class="form-control" value="{{ old('match_text') }}">
                @else
                    <label for="new-match" class="form-label">Nilai minimum (≥)</label>
                    <input id="new-match" type="number" name="match_number" min="0" step="any" required class="form-control" value="{{ old('match_number') }}">
                @endif
            </div>
            <div class="col-md-2">
                <label for="new-score" class="form-label">Skor</label>
                <input id="new-score" type="number" name="score" min="0" step="any" required class="form-control" value="{{ old('score') }}">
            </div>
            <div class="col-md-4">
                <label for="new-note" class="form-label">Catatan (opsional)</label>
                <input id="new-note" type="text" name="note" maxlength="255" class="form-control" value="{{ old('note') }}">
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-retro btn-retro-teal w-100" data-loading-text="Menyimpan...">
                    <i class="bi bi-plus-lg me-1" aria-hidden="true"></i> Tambah
                </button>
            </div>
        </form>
    </x-retro.panel>

    <p class="mt-4"><a href="{{ route('admin.criteria.index') }}"><i class="bi bi-arrow-left"></i> Kembali ke daftar kriteria</a></p>
@endsection