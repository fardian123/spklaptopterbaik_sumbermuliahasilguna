@extends('layouts.base')

@section('robots', 'noindex,nofollow')
@section('body-class', 'retro-auth')

@section('body')
    <main id="konten" class="retro-auth-card">
        <div class="retro-auth-brand">
            <div class="retro-brand-mark" aria-hidden="true"><i class="bi bi-laptop"></i></div>
            <div class="retro-brand-name">{{ config('retrotech.name') }}</div>
            <div class="retro-prompt mt-1">panel_admin.exe</div>
        </div>
        @yield('content')
        <p class="text-center mt-4 mb-0 small text-muted-rt">
            <a href="{{ route('home') }}"><i class="bi bi-arrow-left"></i> Kembali ke beranda</a>
        </p>
    </main>
@endsection