@extends('layouts.admin')

@section('title', 'Perhitungan AHP')

@section('content')
    <div class="retro-page-head">
        <h2>Perhitungan AHP</h2>
        <p>Matriks perbandingan berpasangan. Segitiga bawah terisi otomatis sebagai kebalikan (1/a). Hasil disimpan sebagai arsip dan <strong>tidak</strong> mengubah bobot aktif.</p>
    </div>

    @if ($criteria->isEmpty())
        <div class="retro-alert retro-alert-warning" role="alert">
            <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
            <div>Belum ada kriteria aktif. <a href="{{ route('admin.criteria.index') }}">Kelola kriteria</a> lebih dulu.</div>
        </div>
    @elseif ($tooMany)
        <div class="retro-alert retro-alert-danger" role="alert">
            <i class="bi bi-exclamation-octagon" aria-hidden="true"></i>
            <div>AHP mendukung paling banyak {{ \App\Services\Ahp\AhpService::MAX_CRITERIA }} kriteria aktif. Nonaktifkan sebagian kriteria.</div>
        </div>
    @else
        <x-retro.panel title="Matriks perbandingan berpasangan" icon="bi-diagram-3" :flush="true">
            <form method="POST" action="{{ route('admin.ahp.calculate') }}" novalidate data-retro-loading>
                @csrf

                @if ($errors->any())
                    <div class="p-3 pb-0">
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
                    </div>
                @endif

                <div class="table-responsive">
                    <table class="table table-retro ahp-matrix">
                        <thead>
                            <tr>
                                <th scope="col">Kriteria</th>
                                @foreach ($criteria as $col)
                                    <th scope="col" class="mono">{{ $col->code }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($criteria as $i => $row)
                                <tr>
                                    <th scope="row"><span class="mono">{{ $row->code }}</span><small class="d-block text-muted-rt">{{ $row->name }}</small></th>
                                    @foreach ($criteria as $j => $col)
                                        @if ($i === $j)
                                            <td class="ahp-diagonal mono">1</td>
                                        @elseif ($i < $j)
                                            @php $selected = (string) old('cmp.'.$row->id.'.'.$col->id, $prefill[$row->id][$col->id] ?? '1'); @endphp
                                            <td>
                                                <select name="cmp[{{ $row->id }}][{{ $col->id }}]"
                                                        class="form-select @error('cmp.'.$row->id.'.'.$col->id) is-invalid @enderror"
                                                        data-ahp-select data-ahp-target="{{ $col->id }}-{{ $row->id }}"
                                                        aria-label="{{ $row->code }} dibandingkan {{ $col->code }}">
                                                    @foreach ($scale as $value)
                                                        <option value="{{ $value }}" @selected($selected === $value)>{{ $value }}</option>
                                                    @endforeach
                                                </select>
                                            </td>
                                        @else
                                            @php $mirror = (string) old('cmp.'.$col->id.'.'.$row->id, $prefill[$col->id][$row->id] ?? '1'); @endphp
                                            <td class="ahp-derived" data-ahp-cell="{{ $row->id }}-{{ $col->id }}">{{ \App\Services\Ahp\SaatyScale::reciprocalLabel($mirror) }}</td>
                                        @endif
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="p-3 d-flex flex-wrap gap-2 align-items-center">
                    <button type="submit" class="btn btn-retro btn-retro-teal" data-loading-text="Menghitung...">
                        <i class="bi bi-calculator me-1" aria-hidden="true"></i> Simpan &amp; Hitung AHP
                    </button>
                    <span class="small text-muted-rt">Pilihan awal "1" (sama penting) atau mengikuti perhitungan terakhir yang memakai kriteria yang sama.</span>
                </div>
            </form>
        </x-retro.panel>

        <x-retro.panel title="Skala Saaty" icon="bi-info-circle" class="mt-4" :flush="true">
            <div class="table-responsive">
                <table class="table table-retro">
                    <thead><tr><th scope="col">Nilai</th><th scope="col">Arti</th></tr></thead>
                    <tbody>
                        @foreach ($legend as [$value, $meaning])
                            <tr><td class="mono fw-bold">{{ $value }}</td><td>{{ $meaning }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-retro.panel>
    @endif

    <x-retro.panel title="Riwayat perhitungan" icon="bi-clock-history" class="mt-4" :flush="true">
        @if ($history->isEmpty())
            <div class="retro-empty">Belum ada perhitungan AHP.</div>
        @else
            <div class="table-responsive">
                <table class="table table-retro">
                    <thead>
                        <tr><th scope="col">#</th><th scope="col">Waktu</th><th scope="col">Kriteria</th><th scope="col">CR</th><th scope="col">Status</th><th scope="col">Oleh</th><th scope="col" class="text-end">Aksi</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($history as $row)
                            <tr>
                                <td class="mono">{{ $row->id }}</td>
                                <td class="mono text-nowrap">{{ $row->created_at->format('d/m/Y H:i') }}</td>
                                <td class="mono">{{ $row->criteria_count }}</td>
                                <td class="mono">{{ number_format($row->cr, 4, ',', '.') }}</td>
                                <td><x-retro.badge :tone="$row->is_consistent ? 'success' : 'danger'">{{ $row->is_consistent ? 'Konsisten' : 'Tidak konsisten' }}</x-retro.badge></td>
                                <td>{{ $row->user?->name ?? 'sistem' }}</td>
                                <td class="text-end"><a href="{{ route('admin.ahp.show', $row) }}" class="btn btn-retro btn-retro-ghost btn-sm" aria-label="Lihat AHP {{ $row->id }}"><i class="bi bi-eye" aria-hidden="true"></i></a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-retro.panel>
@endsection

@push('scripts')
    <script src="{{ asset('js/ahp-matrix.js') }}" defer></script>
@endpush