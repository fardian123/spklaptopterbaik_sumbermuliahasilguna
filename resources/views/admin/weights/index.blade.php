@extends('layouts.admin')

@section('title', 'Bobot Kriteria')

@section('content')
    <div class="retro-page-head d-flex flex-wrap justify-content-between align-items-end gap-2">
        <div>
            <h2>Bobot kriteria</h2>
            <p>Hanya <strong>bobot aktif</strong> yang dipakai perhitungan. Hasil AHP tidak otomatis menjadi bobot aktif.</p>
        </div>
        <a href="{{ route('admin.ahp.index') }}" class="btn btn-retro btn-retro-ghost">
            <i class="bi bi-diagram-3 me-1" aria-hidden="true"></i> Hitung dengan AHP
        </a>
    </div>

    <div class="row g-4">
        <div class="col-12 col-xl-5">
            <x-retro.panel title="Bobot aktif" icon="bi-check2-circle" :flush="true">
                @if (! $status['set'])
                    <div class="retro-empty">
                        <i class="bi bi-inbox" aria-hidden="true"></i>
                        Belum ada bobot aktif. Isi bobot manual atau terapkan hasil AHP.
                    </div>
                @else
                    @php $set = $status['set']; @endphp
                    <div class="p-3 pb-0">
                        <div class="d-flex flex-wrap gap-2 align-items-center mb-2">
                            <x-retro.badge :tone="$set->source === 'ahp' ? 'info' : 'warning'">{{ $set->source_label }}</x-retro.badge>
                            <span class="small text-muted-rt">{{ $set->created_at->format('d/m/Y H:i') }} oleh {{ $set->user?->name ?? 'sistem' }}</span>
                        </div>
                        @if ($set->note)
                            <p class="small text-muted-rt mb-2">{{ $set->note }}</p>
                        @endif
                        @unless ($status['matches'])
                            <div class="retro-alert retro-alert-warning" role="alert">
                                <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
                                <div>Daftar kriteria aktif berubah sejak bobot ini disimpan. Atur ulang bobot agar sesuai kriteria aktif sekarang.</div>
                            </div>
                        @endunless
                    </div>
                    <div class="table-responsive">
                        <table class="table table-retro">
                            <thead>
                                <tr><th scope="col">Kriteria</th><th scope="col" class="text-end">Bobot</th><th scope="col">Proporsi</th></tr>
                            </thead>
                            <tbody>
                                @foreach ($set->items->sortBy(fn ($i) => $i->criterion?->sort_order) as $item)
                                    <tr>
                                        <td><span class="mono fw-bold">{{ $item->criterion?->code }}</span><div class="small text-muted-rt">{{ $item->criterion?->name }}</div></td>
                                        <td class="mono text-end">{{ number_format($item->weight, 4, ',', '.') }}</td>
                                        <td style="min-width: 7rem"><progress class="weight-bar" max="100" value="{{ round($item->weight * 100, 2) }}" aria-label="Proporsi {{ $item->criterion?->code }}"></progress></td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr><th scope="row">Total</th><td class="mono text-end fw-bold">{{ number_format($set->items->sum('weight'), 4, ',', '.') }}</td><td></td></tr>
                            </tfoot>
                        </table>
                    </div>
                @endif
            </x-retro.panel>
        </div>

        <div class="col-12 col-xl-7">
            <x-retro.panel title="Atur bobot manual" icon="bi-sliders">
                @if ($criteria->isEmpty())
                    <div class="retro-empty">Belum ada kriteria aktif.</div>
                @else
                    <form id="weights-form" method="POST" action="{{ route('admin.weights.manual') }}" novalidate>
                        @csrf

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

                        <div class="table-responsive">
                            <table class="table table-retro">
                                <thead>
                                    <tr><th scope="col">Kriteria</th><th scope="col" style="width: 9rem">Bobot (0 sampai 1)</th></tr>
                                </thead>
                                <tbody>
                                    @foreach ($criteria as $criterion)
                                        <tr>
                                            <td><span class="mono fw-bold">{{ $criterion->code }}</span><div class="small text-muted-rt">{{ $criterion->name }}</div></td>
                                            <td>
                                                <input type="text" inputmode="decimal" autocomplete="off" data-weight-input
                                                       name="weights[{{ $criterion->id }}]"
                                                       value="{{ old('weights.'.$criterion->id, $prefill[$criterion->id] ?? '') }}"
                                                       class="form-control mono @error('weights.'.$criterion->id) is-invalid @enderror"
                                                       aria-label="Bobot {{ $criterion->code }}">
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <th scope="row">Total</th>
                                        <td><output id="weights-total" class="weight-total" aria-live="polite">0</output></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                        <p id="weights-total-note" class="small text-muted-rt" aria-live="polite"></p>

                        <x-retro.field name="note" label="Catatan (opsional)" :value="null" maxlength="255" help="Mis. alasan perubahan bobot." />

                        <div class="d-flex flex-wrap gap-2">
                            <button type="submit" class="btn btn-retro btn-retro-teal"><i class="bi bi-check2-circle me-1" aria-hidden="true"></i> Simpan &amp; aktifkan</button>
                            <button type="submit" formaction="{{ route('admin.weights.normalize') }}" class="btn btn-retro btn-retro-ghost"><i class="bi bi-arrows-collapse me-1" aria-hidden="true"></i> Normalisasi</button>
                        </div>
                        <p class="small text-muted-rt mt-3 mb-0">Normalisasi hanya mengisi ulang form agar total 1. Tidak ada yang disimpan sebelum Anda menekan "Simpan &amp; aktifkan". Koma desimal (0,25) diterima.</p>
                    </form>
                @endif
            </x-retro.panel>
        </div>
    </div>

    <x-retro.panel title="Riwayat bobot" icon="bi-clock-history" class="mt-4" :flush="true">
        @if ($history->isEmpty())
            <div class="retro-empty">Belum ada riwayat bobot.</div>
        @else
            <div class="table-responsive">
                <table class="table table-retro">
                    <thead>
                        <tr><th scope="col">Waktu</th><th scope="col">Sumber</th><th scope="col">Oleh</th><th scope="col">Catatan</th><th scope="col">Status</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($history as $row)
                            <tr>
                                <td class="mono text-nowrap">{{ $row->created_at->format('d/m/Y H:i') }}</td>
                                <td><x-retro.badge :tone="$row->source === 'ahp' ? 'info' : 'warning'">{{ $row->source_label }}</x-retro.badge></td>
                                <td>{{ $row->user?->name ?? 'sistem' }}</td>
                                <td class="small">
                                    {{ $row->note ?: '—' }}
                                    @if ($row->ahp_calculation_id)
                                        <a href="{{ route('admin.ahp.show', $row->ahp_calculation_id) }}" class="ms-1">lihat AHP</a>
                                    @endif
                                </td>
                                <td><x-retro.badge :tone="$row->is_active ? 'success' : 'neutral'">{{ $row->is_active ? 'Aktif' : 'Arsip' }}</x-retro.badge></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-retro.panel>
@endsection

@push('scripts')
    <script src="{{ asset('js/weights-form.js') }}" defer></script>
@endpush