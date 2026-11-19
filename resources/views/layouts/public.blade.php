@extends('layouts.base')

@section('body')
    <header class="retro-nav-public">
        <div class="container py-2 d-flex align-items-center justify-content-between">
            <a href="{{ route('home') }}" class="retro-brand">
                <span class="retro-brand-mark" aria-hidden="true"><i class="bi bi-laptop"></i></span>
                <span>
                    <span class="retro-brand-name d-block">{{ config('retrotech.name') }}</span>
                    <span class="retro-brand-sub d-block">{{ config('retrotech.tagline') }}</span>
                </span>
            </a>
        </div>
    </header>

    <main id="konten" class="container py-4">
        <x-retro.flash />
        @yield('content')
    </main>

    <footer class="retro-footer mt-5 py-3">
        <div class="container d-flex flex-wrap justify-content-between gap-2">
            <span class="mono">&copy; {{ now()->year }} {{ config('retrotech.name') }}</span>
            <span>Harga ditampilkan sebagai kategori, bukan harga pasti.</span>
        </div>
    </footer>
@endsection