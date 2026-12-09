@extends('layouts.public')

@section('title', 'Pencarian Rekomendasi Laptop')

@push('scripts')
    <script src="{{ asset('js/public-search.js') }}" defer></script>
@endpush

@section('content')
    <section class="pt-2 pb-2" aria-labelledby="judul-pencarian">
        <p class="retro-prompt mb-2">cari_laptop --sesuai-kebutuhan</p>
        <h1 id="judul-pencarian" class="h2 mb-2">Cari rekomendasi laptop</h1>
        <p class="text-muted-rt mb-4">
            Tentukan rentang harga dan keperluan, lalu lihat laptop yang paling sesuai beserta informasi stoknya.
        </p>

        <x-retro.panel title="pencarian.exe" icon="bi-search" style="max-width: 760px">
            @include('public.partials.search-form', ['input' => $input])
        </x-retro.panel>
    </section>

    <section class="mt-5" aria-labelledby="cara-kerja">
        <h2 id="cara-kerja" class="h4 mb-3">Cara menggunakan</h2>
        <ol class="retro-steps">
            <li><strong>Atur harga.</strong> Isi harga minimum dan maksimum, atau kosongkan bila bebas.</li>
            <li><strong>Pilih keperluan.</strong> Ada lima pilihan sesuai kebiasaan pemakaianmu.</li>
            <li><strong>Lihat hasil.</strong> Kamu akan mendapat laptop yang paling sesuai beserta informasi stok dan alasannya.</li>
        </ol>
    </section>
@endsection
