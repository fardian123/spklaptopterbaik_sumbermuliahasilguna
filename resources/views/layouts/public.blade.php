@extends('layouts.base')

@section('body')
    <header class="retro-nav-public">
        <div class="container py-2 d-flex align-items-center justify-content-between gap-2">
            <a href="{{ route('home') }}" class="retro-brand">
                <span class="retro-brand-mark" aria-hidden="true"><i class="bi bi-laptop"></i></span>
                <span>
                    <span class="retro-brand-name d-block">{{ config('retrotech.name') }}</span>
                    <span class="retro-brand-sub d-block">{{ config('retrotech.tagline') }}</span>
                </span>
            </a>

            @auth
                <div class="d-flex align-items-center gap-2">
                    @if (auth()->user()->isAdmin())
                        <a href="{{ route('admin.dashboard') }}" class="btn btn-retro btn-retro-ghost btn-sm">
                            <i class="bi bi-terminal me-1" aria-hidden="true"></i> Panel Admin
                        </a>
                    @endif
                    <span class="small mono text-muted-rt d-none d-sm-inline">{{ auth()->user()->name }}</span>
                    <form method="POST" action="{{ route('logout') }}" class="m-0">
                        @csrf
                        <button type="submit" class="btn btn-retro btn-retro-ghost btn-sm">
                            <i class="bi bi-box-arrow-right me-1" aria-hidden="true"></i> Keluar
                        </button>
                    </form>
                </div>
            @endauth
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
