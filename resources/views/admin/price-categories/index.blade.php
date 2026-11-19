@extends('layouts.admin')

@section('title', 'Kategori Harga')

@section('content')
    <div class="retro-page-head">
        <h2>Kategori harga</h2>
        <p>Interval Rupiah tiap kategori. Dipakai filter harga di halaman publik. Batas bawah inklusif, batas atas eksklusif; batas atas kosong berarti tanpa batas.</p>
    </div>

    @if ($unreviewed > 0)
        <div class="retro-alert retro-alert-warning" role="status">
            <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
            <div>{{ $unreviewed }} kategori belum ditinjau. Interval awal diturunkan dari teks kategori pada data Excel; periksa lalu centang "Sudah ditinjau".</div>
        </div>
    @endif

    @if ($gaps !== [])
        <div class="retro-alert retro-alert-info" role="status">
            <i class="bi bi-info-circle" aria-hidden="true"></i>
            <div>
                Ada celah antar kategori (laptop yang harganya jatuh di celah tidak akan cocok dengan filter harga):
                <ul class="mb-0">
                    @foreach ($gaps as $gap)<li>{{ $gap }}</li>@endforeach
                </ul>
            </div>
        </div>
    @endif

    <x-retro.panel title="interval_harga" icon="bi-cash-coin" :flush="true">
        <div class="table-responsive">
            <table class="table table-retro">
                <thead>
                    <tr>
                        <th scope="col">Kategori</th>
                        <th scope="col">Alternatif</th>
                        <th scope="col">Batas bawah (Rp)</th>
                        <th scope="col">Batas atas (Rp)</th>
                        <th scope="col">Ditinjau</th>
                        <th scope="col"><span class="visually-hidden">Aksi</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($maps as $map)
                        @php $mine = (string) old('_row') === (string) $map->id; @endphp
                        <tr>
                            <td>
                                <strong>{{ $map->name }}</strong>
                                <div class="small text-muted-rt">{{ $map->category }}</div>
                            </td>
                            <td class="mono">{{ $usage[$map->category] ?? 0 }}</td>
                            <td>
                                <label class="visually-hidden" for="min-{{ $map->id }}">Batas bawah {{ $map->name }}</label>
                                <input type="number" id="min-{{ $map->id }}" name="min_price" form="f-{{ $map->id }}" min="0" step="1"
                                       value="{{ $mine ? old('min_price') : $map->min_price }}"
                                       class="form-control @if ($mine && $errors->has('min_price')) is-invalid @endif" required>
                                @if ($mine && $errors->has('min_price'))<div class="retro-field-error">{{ $errors->first('min_price') }}</div>@endif
                            </td>
                            <td>
                                <label class="visually-hidden" for="max-{{ $map->id }}">Batas atas {{ $map->name }}</label>
                                <input type="number" id="max-{{ $map->id }}" name="max_price" form="f-{{ $map->id }}" min="0" step="1"
                                       value="{{ $mine ? old('max_price') : $map->max_price }}" placeholder="tanpa batas"
                                       class="form-control @if ($mine && $errors->has('max_price')) is-invalid @endif">
                                @if ($mine && $errors->has('max_price'))<div class="retro-field-error">{{ $errors->first('max_price') }}</div>@endif
                            </td>
                            <td>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="rev-{{ $map->id }}" name="is_reviewed" value="1" form="f-{{ $map->id }}"
                                           @checked($mine ? old('is_reviewed') : $map->is_reviewed)>
                                    <label class="form-check-label" for="rev-{{ $map->id }}">Sudah ditinjau</label>
                                </div>
                            </td>
                            <td>
                                <form id="f-{{ $map->id }}" method="POST" action="{{ route('admin.price-categories.update', $map) }}">
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="_row" value="{{ $map->id }}">
                                    <button type="submit" class="btn btn-retro btn-retro-teal btn-sm">
                                        <i class="bi bi-save me-1" aria-hidden="true"></i> Simpan
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-retro.panel>

    <p class="small text-muted-rt mt-3">Mengubah interval tidak mengubah hasil perhitungan; hanya memengaruhi cara filter harga publik mencocokkan kategori.</p>
@endsection