@extends('layouts.admin')

@section('title', 'Detail Alternatif')

@section('content')
    <div class="retro-page-head d-flex flex-wrap justify-content-between align-items-end gap-2">
        <div>
            <h2>{{ $alternative->code }} · {{ $alternative->vendor }}</h2>
            <p class="mono">{{ $alternative->product_title }}</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.alternatives.edit', $alternative) }}" class="btn btn-retro btn-retro-teal"><i class="bi bi-pencil me-1" aria-hidden="true"></i> Edit</a>
            <form method="POST" action="{{ route('admin.alternatives.destroy', $alternative) }}"
                  data-confirm="Hapus alternatif {{ $alternative->code }}? Tindakan ini tidak bisa dibatalkan.">
                @csrf @method('DELETE')
                <button type="submit" class="btn btn-retro btn-retro-orange"><i class="bi bi-trash me-1" aria-hidden="true"></i> Hapus</button>
            </form>
            <a href="{{ route('admin.alternatives.index') }}" class="btn btn-retro btn-retro-ghost">Kembali</a>
        </div>
    </div>

    @if ($alternative->needs_review)
        <div class="retro-alert retro-alert-warning" role="note">
            <i class="bi bi-flag" aria-hidden="true"></i>
            <div><strong>Perlu ditinjau.</strong> {{ $alternative->review_note ?: 'Data alternatif ini ditandai diragukan.' }}</div>
        </div>
    @endif

    @unless ($complete)
        <div class="retro-alert retro-alert-danger" role="alert">
            <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
            <div>Nilai kriteria belum lengkap. Alternatif ini belum bisa ikut perhitungan sampai semua nilai terisi (lengkapi pemetaan atau isi override manual).</div>
        </div>
    @endunless

    <div class="row g-4">
        <div class="col-12 col-xl-7">
            <x-retro.panel title="Data produk" icon="bi-laptop">
                @php $range = $alternative->priceCategoryMap; @endphp
                <dl class="retro-kv">
                    <dt>Kode</dt><dd class="mono">{{ $alternative->code }}</dd>
                    <dt>Vendor</dt><dd>{{ $alternative->vendor }}</dd>
                    <dt>Nama produk</dt><dd>{{ $alternative->product_title }}</dd>
                    <dt>SKU (internal)</dt><dd class="mono">{{ $alternative->sku }}</dd>
                    <dt>Prosesor</dt><dd>{{ $alternative->processor }}</dd>
                    <dt>RAM</dt><dd>{{ $alternative->ram_label }}</dd>
                    <dt>Storage</dt><dd>{{ $alternative->storage_label }}</dd>
                    <dt>GPU</dt><dd>{{ $alternative->gpu }}</dd>
                    <dt>Layar</dt><dd>{{ $alternative->screen }}</dd>
                    <dt>Kategori harga</dt>
                    <dd>
                        {{ $alternative->price_category }}
                        @if ($range)
                            <div class="small text-muted-rt">
                                Interval: Rp {{ number_format($range->min_price, 0, ',', '.') }}
                                – {{ $range->max_price === null ? 'tanpa batas atas' : 'Rp '.number_format($range->max_price, 0, ',', '.') }}
                                ({{ $range->is_reviewed ? 'sudah ditinjau' : 'belum ditinjau admin' }})
                            </div>
                        @endif
                    </dd>
                    <dt>Harga aktual</dt><dd>{{ $alternative->actual_price !== null ? 'Rp '.number_format($alternative->actual_price, 0, ',', '.') : '—' }}</dd>
                    <dt>Stok</dt><dd><x-retro.badge :tone="$alternative->stock > 0 ? 'info' : 'danger'">{{ $alternative->stock_label }}</x-retro.badge></dd>
                    <dt>Segmen target</dt><dd><x-retro.badge :tone="$alternative->target_segment->tone()">{{ $alternative->target_segment->label() }}</x-retro.badge></dd>
                    <dt>Status</dt><dd><x-retro.badge :tone="$alternative->is_active ? 'success' : 'neutral'">{{ $alternative->is_active ? 'Aktif' : 'Nonaktif' }}</x-retro.badge></dd>
                </dl>
            </x-retro.panel>
        </div>

        <div class="col-12 col-xl-5">
            <x-retro.panel title="Nilai kriteria" icon="bi-sliders" :flush="true">
                @if ($criteria->isEmpty())
                    <div class="retro-empty">Belum ada kriteria aktif.</div>
                @else
                    <div class="table-responsive">
                        <table class="table table-retro">
                            <thead>
                                <tr>
                                    <th scope="col">Kriteria</th>
                                    <th scope="col">Tipe</th>
                                    <th scope="col">Nilai</th>
                                    <th scope="col">Sumber</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($criteria as $criterion)
                                    @php $row = $stored->get($criterion->id); @endphp
                                    <tr>
                                        <td><span class="mono fw-bold">{{ $criterion->code }}</span><div class="small text-muted-rt">{{ $criterion->name }}</div></td>
                                        <td><x-retro.badge :tone="$criterion->type->tone()">{{ $criterion->type->shortLabel() }}</x-retro.badge></td>
                                        <td class="mono">
                                            @if ($row && $row->value !== null)
                                                {{ $row->value + 0 }}
                                            @else
                                                <x-retro.badge tone="danger">Kosong</x-retro.badge>
                                            @endif
                                        </td>
                                        <td>
                                            @if ($row)
                                                <x-retro.badge :tone="$row->source === 'manual' ? 'warning' : 'neutral'">{{ $row->source === 'manual' ? 'Manual' : 'Otomatis' }}</x-retro.badge>
                                            @else
                                                —
                                            @endif
                                        </td>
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