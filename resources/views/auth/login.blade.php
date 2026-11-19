@extends('layouts.auth')

@section('title', 'Masuk Admin')

@section('content')
    <x-retro.panel title="login.exe" icon="bi-terminal">
        <x-retro.flash />

        <form method="POST" action="{{ route('login.attempt') }}" novalidate data-retro-loading>
            @csrf

            @if ($errors->any())
                <div class="retro-alert retro-alert-danger" role="alert">
                    <i class="bi bi-exclamation-octagon" aria-hidden="true"></i>
                    <div>Periksa kembali isian kamu.</div>
                </div>
            @endif

            <div class="mb-3">
                <label for="email" class="form-label">Email</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}"
                       class="form-control @error('email') is-invalid @enderror"
                       autocomplete="username" autofocus required
                       @error('email') aria-describedby="email-error" @enderror>
                @error('email')
                    <div id="email-error" class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-4">
                <label for="password" class="form-label">Kata sandi</label>
                <div class="input-group has-validation">
                    <input type="password" id="password" name="password"
                           class="form-control @error('password') is-invalid @enderror"
                           autocomplete="current-password" required
                           @error('password') aria-describedby="password-error" @enderror>
                    <button type="button" class="btn btn-retro btn-retro-ghost" data-toggle-password="#password"
                            aria-label="Tampilkan kata sandi" aria-pressed="false">
                        <i class="bi bi-eye" aria-hidden="true"></i>
                    </button>
                </div>
                @error('password')
                    <div id="password-error" class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
            </div>

            <button type="submit" class="btn btn-retro btn-retro-teal w-100" data-loading-text="Memeriksa...">
                <i class="bi bi-box-arrow-in-right me-1" aria-hidden="true"></i> Masuk
            </button>
        </form>
    </x-retro.panel>
@endsection