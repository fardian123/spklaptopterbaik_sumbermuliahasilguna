<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Membuat satu akun admin dari variabel .env (ADMIN_NAME, ADMIN_EMAIL, ADMIN_PASSWORD).
 * Tidak ada kata sandi bawaan. Jika akun sudah ada, kata sandinya TIDAK ditimpa.
 */
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $config = config('retrotech.admin');

        if (blank($config['email']) || blank($config['password'])) {
            throw new RuntimeException('Isi ADMIN_EMAIL dan ADMIN_PASSWORD di file .env sebelum menjalankan seeder.');
        }

        if (mb_strlen($config['password']) < 8) {
            throw new RuntimeException('ADMIN_PASSWORD minimal 8 karakter.');
        }

        $user = User::firstOrNew(['email' => $config['email']]);

        if ($user->exists) {
            if (! $user->is_admin || $user->role !== User::ROLE_ADMIN) {
                $user->is_admin = true;
                $user->role = User::ROLE_ADMIN;
                $user->save();
            }
            $this->command?->warn("Akun {$user->email} sudah ada; kata sandi tidak diubah.");

            return;
        }

        $user->name = $config['name'];
        $user->password = $config['password']; // di-hash oleh cast 'hashed'
        $user->is_admin = true;
        $user->role = User::ROLE_ADMIN;
        $user->email_verified_at = now();
        $user->save();

        $this->command?->info("Admin {$user->email} berhasil dibuat.");
    }
}