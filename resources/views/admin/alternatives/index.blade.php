@extends('layouts.admin')

@section('title', 'Alternatif Laptop')

@section('content')
    <div class="retro-page-head d-flex flex-wrap justify-content-between align-items-end gap-2">
        <div>
            <h2>Alternatif laptop</h2>
            <p>{{ $alternatives->total() }} alternatif ditemukan.</p>
        </div>
        <a href="{{ route('admin.alternatives.create') }}" class="btn btn-retro btn-retro-teal">
            <i class="bi bi-plus-lg me-1" aria-hidden="true"></i> Tambah alternatif
        </a>
    </div>

    <x-retro.panel title="Filter" icon="bi-funnel" class="mb-4">
        <form method="GET" action="{{ route('admin.alternatives.index') }}" class="row g-3 retro-filter">
            <div class="col-12 col-lg-3">
                <label for="q" class="form-label">Cari</label>
                <input id="q" type="search" name="q" class="form-control" value="{{ $filters['q'] }}" placeholder="Kode, vendor, nama, SKU, prosesor">
            </div>
            <div class="col-6 col-lg-2">
                <label for="vendor" class="form-label">Vendor</label>
                <select id="vendor" name="vendor" class="form-select">
                    <option value="">Semua</option>
                    @foreach ($vendors as $vendor)
                        <option value="{{ $vendor }}" @selected($filters['vendor'] === $vendor)>{{ $vendor }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-lg-2">
                <label for="price_category" class="form-label">Kategori harga</label>
                <select id="price_category" name="price_category" class="form-select">
                    <option value="">Semua</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->category }}" @selected($filters['price_category'] === $category->category)>{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-lg-2">
                <label for="segment" class="form-label">Segmen target</label>
                <select id="segment" name="segment" class="form-select">
                    <option value="">Semua</option>
                    @foreach ($segments as $segment)
                        <option value="{{ $segment->value }}" @selected($filters['segment'] === $segment->value)>{{ $segment->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-lg-1">
                <label for="status" class="form-label">Status</label>
                <select id="status" name="status" class="form-select">
                    <option value="">Semua</option>
                    <option value="aktif" @selected($filters['status'] === 'aktif')>Aktif</option>
                    <option value="nonaktif" @selected($filters['status'] === 'nonaktif')>Nonaktif</option>
                    <option value="perlu_ditinjau" @selected($filters['status'] === 'perlu_ditinjau')>Perlu ditinjau</option>
                </select>
            </div>
            <div class="col-12 col-lg-2 d-flex align-items-end gap-2">
                <input type="hidden" name="sort" value="{{ $filters['sort'] }}">
                <input type="hidden" name="dir" value="{{ $filters['dir'] }}">
                <button type="submit" class="btn btn-retro btn-retro-teal flex-grow-1"><i class="bi bi-search" aria-hidden="true"></i> Terapkan</button>
                <a href="{{ route('admin.alternatives.index') }}" class="btn btn-retro btn-retro-ghost" aria-label="Reset filter"><i class="bi bi-x-lg" aria-hidden="true"></i></a>
            </div>
        </form>
    </x-retro.panel>

    <x-retro.panel title="Daftar alternatif" icon="bi-laptop" :flush="true">
        @if ($alternatives->isEmpty())
            <div class="retro-empty">
                <i class="bi bi-inbox" aria-hidden="true"></i>
                Tidak ada alternatif yang cocok dengan filter.
                <div class="mt-2"><a href="{{ route('admin.alternatives.index') }}">Reset filter</a></div>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-retro">
                    <thead>
                        <tr>
                            <x-retro.sort-th field="id" label="Kode" :sort="$filters['sort']" :dir="$filters['dir']" />
                            <x-retro.sort-th field="vendor" label="Vendor" :sort="$filters['sort']" :dir="$filters['dir']" />
                            <x-retro.sort-th field="product_title" label="Nama produk" :sort="$filters['sort']" :dir="$filters['dir']" />
                            <th scope="col">Prosesor</th>
                            <x-retro.sort-th field="ram_gb" label="RAM" :sort="$filters['sort']" :dir="$filters['dir']" />
                            <x-retro.sort-th field="storage_gb" label="Storage" :sort="$filters['sort']" :dir="$filters['dir']" />
                            <th scope="col">GPU</th>
                            <x-retro.sort-th field="price_category" label="Kategori harga" :sort="$filters['sort']" :dir="$filters['dir']" />
                            <x-retro.sort-th field="stock" label="Stok" :sort="$filters['sort']" :dir="$filters['dir']" />
                            <x-retro.sort-th field="target_segment" label="Segmen" :sort="$filters['sort']" :dir="$filters['dir']" />
                            <th scope="col">Status</th>
                            <th scope="col" class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($alternatives as $alternative)
                            <tr>
                                <td class="mono fw-bold">{{ $alternative->code }}</td>
                                <td>{{ $alternative->vendor }}</td>
                                <td class="cell-title">
                                    {{ $alternative->product_title }}
                                    <div class="mono small text-muted-rt">SKU {{ $alternative->sku }}</div>
                                </td>
                                <td>{{ $alternative->processor }}</td>
                                <td class="mono text-nowrap">{{ $alternative->ram_label }}</td>
                                <td class="mono text-nowrap">{{ $alternative->storage_label }}</td>
                                <td>{{ $alternative->gpu }}</td>
                                <td class="small">{{ $alternative->price_category }}</td>
                                <td class="mono text-nowrap">
                                    <x-retro.badge :tone="$alternative->stock > 0 ? 'info' : 'danger'">
                                        {{ $alternative->stock_label }}
                                    </x-retro.badge>
                                </td>
                                <td><x-retro.badge :tone="$alternative->target_segment->tone()">{{ $alternative->target_segment->label() }}</x-retro.badge></td>
                                <td>
                                    <div class="d-flex flex-column gap-1 align-items-start">
                                        <x-retro.badge :tone="$alternative->is_active ? 'success' : 'neutral'">{{ $alternative->is_active ? 'Aktif' : 'Nonaktif' }}</x-retro.badge>
                                        @if ($alternative->needs_review)
                                            <x-retro.badge tone="warning" icon="bi-flag">Perlu ditinjau</x-retro.badge>
                                        @endif
                                        @unless ($values->isComplete($alternative, $criteria))
                                            <x-retro.badge tone="danger" icon="bi-exclamation-triangle">Nilai belum lengkap</x-retro.badge>
                                        @endunless
                                    </div>
                                </td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('admin.alternatives.show', $alternative) }}" class="btn btn-retro btn-retro-ghost btn-sm" aria-label="Detail {{ $alternative->code }}"><i class="bi bi-eye" aria-hidden="true"></i></a>
                                    <a href="{{ route('admin.alternatives.edit', $alternative) }}" class="btn btn-retro btn-retro-ghost btn-sm" aria-label="Edit {{ $alternative->code }}"><i class="bi bi-pencil" aria-hidden="true"></i></a>
                                    <form method="POST" action="{{ route('admin.alternatives.destroy', $alternative) }}" class="d-inline"
                                          data-confirm="Hapus alternatif {{ $alternative->code }}? Tindakan ini tidak bisa dibatalkan.">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-retro btn-retro-orange btn-sm" aria-label="Hapus {{ $alternative->code }}"><i class="bi bi-trash" aria-hidden="true"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="p-3">{{ $alternatives->links() }}</div>
        @endif
    </x-retro.panel>
@endsection