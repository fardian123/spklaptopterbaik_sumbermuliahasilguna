@php
    // Nilai bisa berasal dari old() yang dimanipulasi (array); hanya string yang dipakai.
    $clean = fn ($v) => is_string($v) ? $v : '';
    $minValue = $clean(old('min', $input['min'] ?? ''));
    $maxValue = $clean(old('max', $input['max'] ?? ''));
    $selected = $clean(old('keperluan', $input['keperluan'] ?? ''));

    $meta = [
        'Gamer / High Performance' => ['bi-controller', 'Game modern, rendering, dan beban kerja berat.'],
        'Office / Profesional' => ['bi-briefcase', 'Dokumen, rapat daring, dan kerja harian yang andal.'],
        'Pelajar / Mahasiswa' => ['bi-mortarboard', 'Kuliah, tugas, dan riset dengan performa seimbang.'],
        'Pelajar Entry' => ['bi-book', 'Kebutuhan belajar dasar dengan anggaran terbatas.'],
        'Profesional / Content Creator' => ['bi-camera-video', 'Desain, edit video, dan produksi konten.'],
    ];
@endphp

<form id="cari" method="GET" action="{{ route('recommendation.index') }}" novalidate data-public-search>
    <div class="row g-3">
        <div class="col-12 col-md-6">
            <label for="f-min" class="form-label">Harga minimum <span class="text-muted-rt fw-normal">(opsional)</span></label>
            <div class="input-group">
                <span class="input-group-text retro-addon">Rp</span>
                <input type="text" id="f-min" name="min" value="{{ $minValue }}" inputmode="numeric" autocomplete="off"
                       maxlength="20" placeholder="mis. 5.000.000"
                       class="form-control @error('min') is-invalid @enderror" aria-describedby="e-min">
            </div>
            <div id="e-min" class="retro-field-error" data-error="min" role="alert">@error('min'){{ $message }}@enderror</div>
        </div>

        <div class="col-12 col-md-6">
            <label for="f-max" class="form-label">Harga maksimum <span class="text-muted-rt fw-normal">(opsional)</span></label>
            <div class="input-group">
                <span class="input-group-text retro-addon">Rp</span>
                <input type="text" id="f-max" name="max" value="{{ $maxValue }}" inputmode="numeric" autocomplete="off"
                       maxlength="20" placeholder="mis. 12.000.000"
                       class="form-control @error('max') is-invalid @enderror" aria-describedby="e-max">
            </div>
            <div id="e-max" class="retro-field-error" data-error="max" role="alert">@error('max'){{ $message }}@enderror</div>
        </div>
    </div>

    <fieldset class="mt-4">
        <legend class="form-label">Keperluan utama <span aria-hidden="true">*</span></legend>
        <div class="row g-2">
            @foreach (\App\Enums\TargetSegment::cases() as $case)
                @php [$icon, $desc] = $meta[$case->value] ?? ['bi-laptop', '']; @endphp
                <div class="col-12 col-md-6">
                    <input class="retro-choice-input visually-hidden" type="radio" name="keperluan"
                           id="k-{{ $loop->index }}" value="{{ $case->value }}" @checked($selected === $case->value) required>
                    <label class="retro-choice" for="k-{{ $loop->index }}">
                        <i class="bi {{ $icon }}" aria-hidden="true"></i>
                        <span><strong>{{ $case->label() }}</strong><small>{{ $desc }}</small></span>
                    </label>
                </div>
            @endforeach
        </div>
        <div class="retro-field-error" data-error="keperluan" role="alert">@error('keperluan'){{ $message }}@enderror</div>
    </fieldset>

    <button type="submit" class="btn btn-retro btn-retro-orange btn-lg mt-3" data-loading-text="Mencari...">
        <i class="bi bi-search me-1" aria-hidden="true"></i> Cari rekomendasi
    </button>
</form>