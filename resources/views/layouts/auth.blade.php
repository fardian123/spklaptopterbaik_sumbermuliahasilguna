@extends('layouts.base')

@section('robots', 'noindex,nofollow')
@section('body-class', 'retro-auth')

@section('body')
    <main id="konten" class="retro-auth-card">
        <div class="retro-auth-brand">
            <div class="retro-brand-mark" aria-hidden="true"><i class="bi bi-laptop"></i></div>
            <div class="retro-brand-name">{{ config('retrotech.name') }}</div>
            <div class="retro-prompt mt-1">{{ config('retrotech.tagline') }}</div>
        </div>
        @yield('content')
    </main>
@endsection
