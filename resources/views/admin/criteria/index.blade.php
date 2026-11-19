@extends('layouts.admin')

@section('title', 'Kriteria')

@section('content')
    <div class="retro-page-head d-flex flex-wrap justify-content-between align-items-end gap-2">
        <div>
            <h2>Manajemen kriteria</h2>
            <p>Kriteria aktif menjadi dasar perhitungan bobot dan perangkingan.</p>
        </div>
        <a href="{{ route('admin.criteria.create') }}" class="btn btn-retro btn-retro-teal">
            <i class="bi bi-plus-lg me-1" aria-hidden="true"></i> Tambah kriteria
        </a>
    </div>

    <x-retro.panel title="Daftar kriteria" icon="bi-sliders" :flush="true">
        @if ($criteria->isEmpty())
            <div class="retro-empty">
                <i class="bi bi-inbox" aria-hidden="true"></i>
                Belum ada kriteria. Jalankan seeder atau tambahkan kriteria baru.
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-retro">
                    <thead>
                        <tr>
                            <th scope="col">Kode</th>
                            <th scope="col">Nama</th>
                            <th scope="col">Tipe</th>
                            <th scope="col">Sumber atribut</th>
                            <th scope="col">Pemetaan</th>
                            <th scope="col">Status</th>
                            <th scope="col" class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($criteria as $criterion)
                            <tr>
                                <td class="mono fw-bold">{{ $criterion->code }}</td>
                                <td>
                                    {{ $criterion->name }}
                                    @if ($criterion->description)
                                        <div class="small text-muted-rt">{{ $criterion->description }}</div>
                                    @endif
                                </td>
                                <td><x-retro.badge :tone="$criterion->type->tone()">{{ $criterion->type->shortLabel() }}</x-retro.badge></td>
                                <td>{{ $criterion->source_attribute->label() }}</td>
                                <td class="mono">
                                    @if ($criterion->source_attribute->mapKind())
                                        {{ $criterion->value_maps_count }} aturan
                                    @else
                                        —
                                    @endif
                                </td>
                                <td>
                                    <x-retro.badge :tone="$criterion->is_active ? 'success' : 'neutral'">
                                        {{ $criterion->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </x-retro.badge>
                                </td>
                                <td class="text-end text-nowrap">
                                    @if ($criterion->source_attribute->mapKind())
                                        <a href="{{ route('admin.criteria.maps.index', $criterion) }}" class="btn btn-retro btn-retro-ghost btn-sm">
                                            <i class="bi bi-diagram-2" aria-hidden="true"></i> Pemetaan
                                        </a>
                                    @endif
                                    <a href="{{ route('admin.criteria.edit', $criterion) }}" class="btn btn-retro btn-retro-ghost btn-sm">
                                        <i class="bi bi-pencil" aria-hidden="true"></i> Edit
                                    </a>
                                    <form method="POST" action="{{ route('admin.criteria.toggle', $criterion) }}" class="d-inline">
                                        @csrf @method('PATCH')
                                        <button type="submit" class="btn btn-retro btn-retro-ghost btn-sm">
                                            <i class="bi {{ $criterion->is_active ? 'bi-toggle-on' : 'bi-toggle-off' }}" aria-hidden="true"></i>
                                            {{ $criterion->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.criteria.destroy', $criterion) }}" class="d-inline"
                                          data-confirm="Hapus kriteria {{ $criterion->code }}? Nilai kriteria pada semua alternatif ikut terhapus.">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-retro btn-retro-orange btn-sm">
                                            <i class="bi bi-trash" aria-hidden="true"></i> Hapus
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-retro.panel>
@endsection