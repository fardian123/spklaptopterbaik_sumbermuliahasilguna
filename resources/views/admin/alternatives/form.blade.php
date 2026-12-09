@extends('layouts.admin')

@php $editing = $alternative->exists; @endphp

@section('title', $editing ? 'Edit Alternatif' : 'Tambah Alternatif')

@section('content')
    <div class="retro-page-head">
        <h2>{{ $editing ? 'Edit alternatif ' . $alternative->code : 'Tambah alternatif' }}</h2>
        <p>Tanpa gambar produk. Nilai kriteria dihitung dari spesifikasi lewat tabel pemetaan.</p>
    </div>

    <form id="alternative-form" method="POST" novalidate data-retro-loading
        action="{{ $editing ? route('admin.alternatives.update', $alternative) : route('admin.alternatives.store') }}"
        data-preview-url="{{ route('admin.alternatives.preview') }}">
        @csrf
        @if ($editing) @method('PUT') @endif
        @foreach ($suggestions as $attribute => $texts)
            <datalist id="dl-{{ $attribute }}">
                @foreach ($texts as $text)
                    <option value="{{ $text }}"></option>
                @endforeach
            </datalist>
        @endforeach

        @if ($errors->any())
            <div class="retro-alert retro-alert-danger" role="alert">
                <i class="bi bi-exclamation-octagon" aria-hidden="true"></i>
                <div>
                    Periksa kembali isian berikut:
                    <ul class="mb-0 ps-3">
                        @foreach ($errors->all() as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        <div class="row g-4">
            <div class="col-12 col-xl-8">
                <x-retro.panel title="Data produk" icon="bi-laptop">
                    <div class="retro-form-section">
                        <div class="retro-form-section-title">1. Identitas produk</div>
                        <div class="row">
                            <x-retro.field class="col-md-4" name="code" label="Kode" :value="$alternative->code"
                                :required="true" maxlength="20" />
                            <x-retro.field class="col-md-8" name="sku" label="SKU (internal)" :value="$alternative->sku"
                                :required="true" maxlength="50" help="Tidak ditampilkan ke pengunjung publik." />
                            <x-retro.field class="col-md-4" name="vendor" label="Vendor" :value="$alternative->vendor"
                                :required="true" maxlength="100" />
                            <x-retro.field class="col-md-8" name="product_title" label="Nama produk"
                                :value="$alternative->product_title" :required="true" maxlength="255" />
                        </div>
                    </div>

                    <div class="retro-form-section">
                        <div class="retro-form-section-title">2. Spesifikasi teknis</div>
                        <div class="row">
                            <x-retro.field class="col-md-6" name="processor" label="Prosesor"
                                :value="$alternative->processor" :required="true" maxlength="100" list="dl-processor"
                                help="Pilih dari saran agar nilai kriteria terhitung otomatis." />
                            <x-retro.field class="col-md-6" name="gpu" label="Kartu grafis (GPU)" :value="$alternative->gpu"
                                :required="true" maxlength="100" list="dl-gpu" />
                            <x-retro.field class="col-md-3" name="ram_gb" label="RAM (GB)" type="number" min="1"
                                :value="$alternative->ram_gb" :required="true" />
                            <x-retro.field class="col-md-3" name="storage_gb" label="Storage (GB)" type="number" min="1"
                                :value="$alternative->storage_gb" :required="true" help="1 TB = 1024" />
                            <x-retro.field class="col-md-6" name="screen" label="Layar" :value="$alternative->screen"
                                :required="true" maxlength="100" list="dl-screen" />
                        </div>
                    </div>

                    <div class="retro-form-section">
                        <div class="retro-form-section-title">3. Harga &amp; stok</div>
                        <div class="row">
                            <x-retro.select class="col-md-5" name="price_category" label="Kategori harga" :required="true"
                                placeholder="Pilih kategori" :options="$categories->pluck('category', 'category')->all()"
                                :value="$alternative->price_category" />
                            <x-retro.field class="col-md-4" name="actual_price" label="Harga aktual (Rp, opsional)"
                                type="number" min="0" :value="$alternative->actual_price"
                                help="Kosongkan bila tidak diketahui. Jangan diisi dengan perkiraan." />
                            <x-retro.field class="col-md-3" name="stock" label="Stok (unit)"
                                type="number" min="0" :value="$alternative->stock ?? 0"
                                help="Isi 0 bila stok habis." />
                        </div>
                    </div>

                    <div class="retro-form-section">
                        <div class="retro-form-section-title">4. Segmen target</div>
                        <x-retro.select name="target_segment" label="Segmen target" :required="true"
                            placeholder="Pilih segmen" :options="$segments" :value="$alternative->target_segment?->value" />
                    </div>

                    <div class="retro-form-section">
                        <div class="retro-form-section-title">Status dan tinjauan</div>
                        <input type="hidden" name="is_active" value="0">
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1"
                                @checked((bool) old('is_active', $alternative->is_active))>
                            <label class="form-check-label" for="is_active">Aktif (ikut perhitungan dan rekomendasi)</label>
                        </div>
                        <input type="hidden" name="needs_review" value="0">
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" id="needs_review" name="needs_review" value="1"
                                @checked((bool) old('needs_review', $alternative->needs_review))>
                            <label class="form-check-label" for="needs_review">Tandai perlu ditinjau (data
                                diragukan)</label>
                        </div>
                        <x-retro.field name="review_note" label="Catatan tinjauan" :value="$alternative->review_note"
                            maxlength="255" />
                    </div>
                </x-retro.panel>
            </div>

            <div class="col-12 col-xl-4">
                <x-retro.panel title="5. Nilai kriteria" icon="bi-sliders" :flush="true">
                    @if ($criteria->isEmpty())
                        <div class="retro-empty">Belum ada kriteria aktif.</div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-retro">
                                <thead>
                                    <tr>
                                        <th scope="col">Kriteria</th>
                                        <th scope="col">Otomatis</th>
                                        <th scope="col">Override</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($criteria as $criterion)
                                        @php $row = $stored->get($criterion->id); @endphp
                                        <tr>
                                            <td><span class="mono fw-bold">{{ $criterion->code }}</span>
                                                <div class="small text-muted-rt">{{ $criterion->name }}</div>
                                            </td>
                                            <td class="mono" data-preview-cell="{{ $criterion->id }}"
                                                data-maps-url="{{ route('admin.criteria.maps.index', $criterion) }}">
                                                @if ($row && $row->source === 'auto' && $row->value === null)
                                                    <span class="retro-badge retro-badge-danger">Belum terpetakan</span>
                                                    <a class="small d-block" href="{{ route('admin.criteria.maps.index', $criterion) }}"
                                                        target="_blank" rel="noopener">Tambah pemetaan</a>
                                                @elseif ($row && $row->source === 'auto')
                                                    {{ $row->value + 0 }}
                                                @else
                                                    —
                                                @endif
                                            </td>
                                            <td>
                                                <input type="number" step="any" min="0" name="manual[{{ $criterion->id }}]"
                                                    class="form-control @error('manual.' . $criterion->id) is-invalid @enderror"
                                                    value="{{ old('manual.' . $criterion->id, ($row && $row->source === 'manual') ? $row->value + 0 : '') }}"
                                                    aria-label="Override nilai {{ $criterion->code }}">
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <p id="preview-status" class="small text-muted-rt px-3 pt-2" aria-live="polite"></p>
                        <p class="small text-muted-rt px-3 pb-3 mb-0">Kosongkan override agar nilai mengikuti pemetaan otomatis.
                            Override manual dipertahankan saat data diubah.</p>
                    @endif
                </x-retro.panel>
            </div>
        </div>

        <div class="d-flex gap-2 mt-4">
            <button type="submit" class="btn btn-retro btn-retro-teal" data-loading-text="Menyimpan...">
                <i class="bi bi-save me-1" aria-hidden="true"></i> Simpan
            </button>
            <a href="{{ $editing ? route('admin.alternatives.show', $alternative) : route('admin.alternatives.index') }}"
                class="btn btn-retro btn-retro-ghost">Batal</a>
        </div>
    </form>
@endsection

@push('scripts')
    <script src="{{ asset('js/alternative-form.js') }}" defer></script>
@endpush