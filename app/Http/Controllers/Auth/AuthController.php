<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Services\Activity\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $key = $request->throttleKey();
        $maxAttempts = (int) config('retrotech.login.max_attempts');
        $decay = (int) config('retrotech.login.decay_seconds');

        if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
            $seconds = RateLimiter::availableIn($key);
            ActivityLogger::record('login.locked', 'Login diblokir sementara', ['email' => $this->emailForLog($request)]);

            throw ValidationException::withMessages([
                'email' => "Terlalu banyak percobaan masuk. Coba lagi dalam {$seconds} detik.",
            ])->status(429);
        }

        // Auth::attempt memverifikasi kata sandi dengan Hash facade (bcrypt/argon sesuai konfigurasi Laravel).
        $authenticated = Auth::attempt($request->only('email', 'password'));

        if ($authenticated && ! (Auth::user()->isAdmin() || Auth::user()->isUser())) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            $authenticated = false;
        }

        if (! $authenticated) {
            RateLimiter::hit($key, $decay);
            ActivityLogger::record('login.failed', 'Percobaan masuk gagal', ['email' => $this->emailForLog($request)]);

            throw ValidationException::withMessages([
                'email' => 'Email atau kata sandi salah.',
            ]);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate(); // cegah session fixation

        $user = Auth::user();

        if ($user->isAdmin()) {
            ActivityLogger::record('login.success', 'Admin berhasil masuk', ['role' => 'admin']);

            return redirect()->intended(route('admin.dashboard'));
        }

        ActivityLogger::record('login.success', 'Pengguna berhasil masuk', ['role' => 'user']);

        // Cegah user non-admin diarahkan ke URL admin yang sempat dicoba sebelum login.
        $intended = (string) $request->session()->get('url.intended', '');
        $intendedPath = (string) parse_url($intended, PHP_URL_PATH);
        if ($intendedPath === '/admin' || str_starts_with($intendedPath, '/admin/')) {
            $request->session()->forget('url.intended');

            return redirect()->route('home');
        }

        return redirect()->intended(route('home'));
    }

    public function logout(Request $request): RedirectResponse
    {
        $label = $request->user()?->isAdmin() ? 'Admin keluar' : 'Pengguna keluar';
        ActivityLogger::record('logout', $label);

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Kamu sudah keluar.');
    }

    private function emailForLog(Request $request): string
    {
        return mb_substr((string) $request->input('email'), 0, 100);
    }
}
