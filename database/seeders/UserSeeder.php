<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Membuat akun pengguna (role user) dari konfigurasi/env (USER_NAME, USER_EMAIL, USER_PASSWORD).
 * Jika akun sudah ada, kata sandinya TIDAK ditimpa.
 */
class UserSeeder extends Seeder
{
    public function run(): void
    {
        $config = config('retrotech.user');

        if (blank($config['email']) || blank($config['password'])) {
            throw new RuntimeException('Isi USER_EMAIL dan USER_PASSWORD sebelum menjalankan seeder.');
        }

        if (mb_strlen($config['password']) < 8) {
            throw new RuntimeException('USER_PASSWORD minimal 8 karakter.');
        }

        $user = User::firstOrNew(['email' => $config['email']]);

        if ($user->exists) {
            $this->command?->warn("Akun {$user->email} sudah ada; kata sandi tidak diubah.");

            return;
        }

        $user->name = $config['name'];
        $user->password = $config['password']; // di-hash oleh cast 'hashed'
        $user->is_admin = false;
        $user->role = User::ROLE_USER;
        $user->email_verified_at = now();
        $user->save();

        $this->command?->info("User {$user->email} berhasil dibuat.");
    }
}
