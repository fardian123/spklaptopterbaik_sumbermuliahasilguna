@extends('layouts.admin')

@section('title', 'Profil Admin')

@section('content')
    <div class="retro-page-head">
        <h2>Profil &amp; kata sandi</h2>
        <p>Perbarui data akun admin dan ganti kata sandi.</p>
    </div>

    <div class="row g-4">
        <div class="col-12 col-lg-6">
            <x-retro.panel title="Data akun" icon="bi-person-badge">
                <form method="POST" action="{{ route('admin.profile.update') }}" novalidate data-retro-loading>
                    @csrf
                    @method('PUT')

                    <div class="mb-3">
                        <label for="name" class="form-label">Nama</label>
                        <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}"
                               class="form-control @error('name') is-invalid @enderror" autocomplete="name" required>
                        @error('name')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-4">
                        <label for="profile-email" class="form-label">Email</label>
                        <input type="email" id="profile-email" name="email" value="{{ old('email', $user->email) }}"
                               class="form-control @error('email') is-invalid @enderror" autocomplete="email" required>
                        @error('email')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>

                    <button type="submit" class="btn btn-retro btn-retro-teal" data-loading-text="Menyimpan...">
                        <i class="bi bi-save me-1" aria-hidden="true"></i> Simpan profil
                    </button>
                </form>
            </x-retro.panel>
        </div>

        <div class="col-12 col-lg-6">
            <x-retro.panel title="Ganti kata sandi" icon="bi-key">
                <form method="POST" action="{{ route('admin.profile.password') }}" novalidate data-retro-loading>
                    @csrf
                    @method('PUT')

                    <div class="mb-3">
                        <label for="current_password" class="form-label">Kata sandi saat ini</label>
                        <input type="password" id="current_password" name="current_password"
                               class="form-control @error('current_password') is-invalid @enderror"
                               autocomplete="current-password" required>
                        @error('current_password')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label">Kata sandi baru</label>
                        <input type="password" id="password" name="password"
                               class="form-control @error('password') is-invalid @enderror"
                               autocomplete="new-password" required aria-describedby="password-help">
                        <div id="password-help" class="form-text">Minimal 8 karakter, mengandung huruf dan angka.</div>
                        @error('password')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-4">
                        <label for="password_confirmation" class="form-label">Ulangi kata sandi baru</label>
                        <input type="password" id="password_confirmation" name="password_confirmation"
                               class="form-control" autocomplete="new-password" required>
                    </div>

                    <button type="submit" class="btn btn-retro btn-retro-orange" data-loading-text="Menyimpan...">
                        <i class="bi bi-shield-lock me-1" aria-hidden="true"></i> Ganti kata sandi
                    </button>
                </form>
            </x-retro.panel>
        </div>
    </div>
@endsection