@extends('layouts.public')

@section('title', 'Hasil Rekomendasi')
@section('robots', 'noindex,follow')

@push('scripts')
    <script src="{{ asset('js/public-search.js') }}" defer></script>
@endpush

@section('content')
    <h1 class="h3 mb-3">Hasil rekomendasi</h1>

    <div class="d-flex flex-wrap gap-2 mb-4" aria-label="Filter terpilih">
        <x-retro.badge tone="info" icon="bi-bullseye">Keperluan: {{ $result['segment_label'] }}</x-retro.badge>
        <x-retro.badge tone="neutral" icon="bi-cash-coin">Harga: {{ $result['price_text'] }}</x-retro.badge>
    </div>

    <x-retro.panel title="ubah_filter.exe" icon="bi-sliders" class="mb-4">
        @include('public.partials.search-form', ['input' => $input])
    </x-retro.panel>

    @if (! $result['available'])
        <x-retro.panel title="status.log" icon="bi-arrow-repeat">
            <div class="retro-empty">
                <i class="bi bi-arrow-repeat" aria-hidden="true"></i>
                <h2 class="h5">Rekomendasi sedang diperbarui</h2>
                <p class="mb-0">Data laptop sedang dalam pembaruan. Silakan coba lagi beberapa saat lagi.</p>
            </div>
        </x-retro.panel>
    @elseif ($result['items'] !== [])
        <p class="mb-3" role="status">
            @if ($result['total'] > $result['shown'])
                Menampilkan {{ $result['shown'] }} dari {{ $result['total'] }} laptop yang sesuai.
            @else
                Ditemukan {{ $result['total'] }} laptop yang sesuai.
            @endif
        </p>

        <div class="row g-4">
            @foreach ($result['items'] as $item)
                <div class="col-12 col-lg-6">
                    <article class="retro-laptop {{ $item['utama'] ? 'is-primary' : '' }}">
                        <header>
                            <x-retro.badge :tone="$item['utama'] ? 'warning' : 'info'" :icon="$item['utama'] ? 'bi-trophy-fill' : 'bi-hand-thumbs-up'">{{ $item['label'] }}</x-retro.badge>
                            <h2 class="retro-laptop-title">{{ $item['nama'] }}</h2>
                            <div class="retro-laptop-vendor">{{ $item['vendor'] }}</div>
                        </header>

                        <dl class="retro-specs">
                            <div><dt>Prosesor</dt><dd>{{ $item['prosesor'] }}</dd></div>
                            <div><dt>RAM</dt><dd>{{ $item['ram'] }}</dd></div>
                            <div><dt>Penyimpanan</dt><dd>{{ $item['penyimpanan'] }}</dd></div>
                            <div><dt>GPU</dt><dd>{{ $item['gpu'] }}</dd></div>
                            <div><dt>Layar</dt><dd>{{ $item['layar'] }}</dd></div>
                            <div><dt>Stok</dt><dd>{{ $item['stok'] > 0 ? $item['stok'].' unit' : 'Habis (0 unit)' }}</dd></div>
                        </dl>

                        <div class="d-flex flex-wrap gap-2 mb-2">
                            <x-retro.badge tone="neutral" icon="bi-cash-coin">{{ $item['kategori_harga'] }}@if ($item['rentang_harga'] !== '') · {{ $item['rentang_harga'] }}@endif</x-retro.badge>
                            <x-retro.badge tone="success" icon="bi-bullseye">{{ $item['segmen'] }}</x-retro.badge>
                            <x-retro.badge :tone="$item['stok'] > 0 ? 'info' : 'danger'" :icon="$item['stok'] > 0 ? 'bi-box-seam' : 'bi-x-circle'">
                                {{ $item['stok'] > 0 ? 'Stok: '.$item['stok'].' unit' : 'Stok habis' }}
                            </x-retro.badge>
                        </div>
                        <p class="retro-laptop-reason mb-0">{{ $item['alasan'] }}</p>
                    </article>
                </div>
            @endforeach
        </div>
    @else
        <x-retro.panel title="hasil_kosong.log" icon="bi-search">
            <div class="retro-empty">
                <i class="bi bi-search" aria-hidden="true"></i>
                @if ($result['segment_total'] === 0)
                    <h2 class="h5">Belum ada laptop untuk keperluan ini</h2>
                    <p>Saat ini belum ada laptop yang cocok dengan keperluan <strong>{{ $result['segment_label'] }}</strong>. Kamu dapat mencoba keperluan lain.</p>
                @else
                    <h2 class="h5">Belum ada laptop yang cocok</h2>
                    <p>
                        Tidak ada laptop untuk keperluan <strong>{{ $result['segment_label'] }}</strong>
                        pada rentang harga <strong>{{ $result['price_text'] }}</strong>.
                        Kami tidak memperluas pencarian atau mengganti keperluan secara otomatis.
                    </p>
                @endif
                <a href="#cari" class="btn btn-retro btn-retro-teal"><i class="bi bi-sliders me-1" aria-hidden="true"></i> Ubah filter</a>
            </div>

            @if ($result['suggestions'] !== [])
                <hr>
                <h3 class="h6">Rentang harga yang tersedia untuk keperluan ini</h3>
                <ul class="list-unstyled d-grid gap-2 mb-0">
                    @foreach ($result['suggestions'] as $suggestion)
                        <li>
                            <a href="{{ route('recommendation.index', $suggestion['params']) }}">
                                {{ $suggestion['name'] }} ({{ $suggestion['range'] }})
                            </a>
                            <span class="text-muted-rt">— {{ $suggestion['count'] }} laptop</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-retro.panel>
    @endif
@endsection