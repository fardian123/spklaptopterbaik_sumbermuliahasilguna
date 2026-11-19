@extends('layouts.admin')

@php $editing = $criterion->exists; @endphp

@section('title', $editing ? 'Edit Kriteria' : 'Tambah Kriteria')

@section('content')
    <div class="retro-page-head">
        <h2>{{ $editing ? 'Edit kriteria '.$criterion->code : 'Tambah kriteria' }}</h2>
        <p>Atur kode, tipe, dan atribut alternatif yang menjadi sumber nilainya.</p>
    </div>

    <x-retro.panel :title="$editing ? 'ubah_kriteria.exe' : 'kriteria_baru.exe'" icon="bi-sliders" style="max-width: 760px">
        @if ($editing)
            <div class="retro-alert retro-alert-warning" role="note">
                <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
                <div>Mengubah sumber atribut menghitung ulang nilai semua alternatif. Perubahan tipe atau status membuat hasil perhitungan lama tidak mutakhir.</div>
            </div>
        @endif

        <form method="POST" action="{{ $editing ? route('admin.criteria.update', $criterion) : route('admin.criteria.store') }}" novalidate data-retro-loading>
            @csrf
            @if ($editing) @method('PUT') @endif

            <div class="row">
                <div class="col-md-4">
                    <x-retro.field name="code" label="Kode" :value="$criterion->code" :required="true" maxlength="10" help="Contoh: C1, C7" />
                </div>
                <div class="col-md-8">
                    <x-retro.field name="name" label="Nama kriteria" :value="$criterion->name" :required="true" maxlength="100" />
                </div>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <x-retro.select name="type" label="Tipe" :required="true"
                        :options="collect($types)->mapWithKeys(fn ($t) => [$t->value => $t->label()])->all()"
                        :value="$criterion->type?->value" />
                </div>
                <div class="col-md-6">
                    <x-retro.select name="source_attribute" label="Sumber atribut" :required="true" placeholder="Pilih sumber"
                        :options="collect($sources)->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all()"
                        :value="$criterion->source_attribute?->value" />
                </div>
            </div>

            <div class="mb-3">
                <label for="f-description" class="form-label">Deskripsi (opsional)</label>
                <textarea id="f-description" name="description" rows="2" maxlength="500"
                          class="form-control @error('description') is-invalid @enderror">{{ old('description', $criterion->description) }}</textarea>
                @error('description')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>

            <div class="row align-items-end">
                <div class="col-md-4">
                    <x-retro.field name="sort_order" label="Urutan" type="number" min="0" :value="$criterion->sort_order" />
                </div>
                <div class="col-md-8 mb-3">
                    <input type="hidden" name="is_active" value="0">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1"
                               @checked((bool) old('is_active', $criterion->is_active))>
                        <label class="form-check-label" for="is_active">Kriteria aktif (ikut dalam perhitungan)</label>
                    </div>
                </div>
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-retro btn-retro-teal" data-loading-text="Menyimpan...">
                    <i class="bi bi-save me-1" aria-hidden="true"></i> Simpan
                </button>
                <a href="{{ route('admin.criteria.index') }}" class="btn btn-retro btn-retro-ghost">Batal</a>
            </div>
        </form>
    </x-retro.panel>
@endsection