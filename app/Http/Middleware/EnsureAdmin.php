<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Membatasi akses ke area admin.
 * - Tamu diarahkan ke halaman login.
 * - Pengguna login yang bukan admin ditolak (403).
 * - Halaman admin tidak boleh disimpan di cache peramban (mencegah tombol "Kembali" setelah logout).
 */
class EnsureAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->guest(route('login'));
        }

        if (! $user->isAdmin()) {
            abort(403, 'Akses khusus admin.');
        }

        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}