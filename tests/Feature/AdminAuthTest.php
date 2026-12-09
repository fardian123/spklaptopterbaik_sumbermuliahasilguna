<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAuthTest extends TestCase
{
    use RefreshDatabase;

    private function admin(string $password = 'Rahasia123'): User
    {
        return User::factory()->admin()->create(['password' => $password]);
    }

    private function regularUser(string $password = 'Rahasia123'): User
    {
        return User::factory()->user()->create(['password' => $password]);
    }

    public function test_halaman_awal_adalah_halaman_login_tanpa_login_dan_tanpa_istilah_metode(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Masuk')
            ->assertSee('login.exe')
            ->assertDontSee(['AHP', 'SAW']);
    }

    public function test_tamu_diarahkan_ke_login_saat_membuka_admin_atau_pencarian(): void
    {
        $this->get('/admin')->assertRedirect(route('login'));
        $this->get('/admin/profil')->assertRedirect(route('login'));
        $this->get(route('home'))->assertRedirect(route('login'));
        $this->get(route('recommendation.index', ['keperluan' => 'Office / Profesional']))->assertRedirect(route('login'));
    }

    public function test_halaman_login_dapat_dibuka_di_root_dan_admin_login_diarahkan_ke_root(): void
    {
        $this->get(route('login'))->assertOk()->assertSee('Masuk');
        $this->get('/admin/login')->assertRedirect(route('login'));
    }

    public function test_admin_dapat_login_dan_masuk_dashboard(): void
    {
        $admin = $this->admin();

        $this->post(route('login.attempt'), ['email' => $admin->email, 'password' => 'Rahasia123'])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
        $this->get(route('admin.dashboard'))->assertOk()->assertSee('Dashboard');
        $this->assertDatabaseHas('activity_logs', ['action' => 'login.success', 'user_id' => $admin->id]);
    }

    public function test_user_dapat_login_melalui_halaman_yang_sama_dan_masuk_pencarian(): void
    {
        $user = $this->regularUser();

        $this->post(route('login.attempt'), ['email' => $user->email, 'password' => 'Rahasia123'])
            ->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($user);
        $this->get(route('home'))->assertOk()->assertSee('Cari rekomendasi laptop');
        $this->assertDatabaseHas('activity_logs', ['action' => 'login.success', 'user_id' => $user->id]);
    }

    public function test_user_yang_sebelumnya_mencoba_admin_tetap_diarahkan_ke_pencarian_setelah_login(): void
    {
        $user = $this->regularUser();

        $this->get('/admin')->assertRedirect(route('login'));

        $this->post(route('login.attempt'), ['email' => $user->email, 'password' => 'Rahasia123'])
            ->assertRedirect(route('home'));
    }

    public function test_pengguna_sudah_login_diarahkan_sesuai_role_saat_membuka_root(): void
    {
        $admin = $this->admin();
        $user = $this->regularUser();

        $this->actingAs($admin)->get('/')->assertRedirect(route('admin.dashboard'));
        $this->actingAs($user)->get('/')->assertRedirect(route('home'));
    }

    public function test_login_gagal_dengan_kata_sandi_salah(): void
    {
        $admin = $this->admin();

        $this->from(route('login'))
            ->post(route('login.attempt'), ['email' => $admin->email, 'password' => 'salah-total'])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertDatabaseHas('activity_logs', ['action' => 'login.failed']);
    }

    public function test_validasi_login_menolak_input_kosong(): void
    {
        $this->post(route('login.attempt'), [])->assertSessionHasErrors(['email', 'password']);
    }

    public function test_pengguna_role_tidak_valid_tidak_bisa_login(): void
    {
        $user = User::factory()->create(['password' => 'Rahasia123']);
        $user->forceFill(['role' => 'tamu', 'is_admin' => false])->save();

        $this->post(route('login.attempt'), ['email' => $user->email, 'password' => 'Rahasia123'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_pengguna_non_admin_yang_sudah_login_ditolak_di_area_admin(): void
    {
        $user = $this->regularUser();

        $this->actingAs($user)->get(route('admin.dashboard'))->assertForbidden();
    }

    public function test_login_dibatasi_setelah_lima_percobaan_gagal(): void
    {
        $admin = $this->admin();

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.attempt'), ['email' => $admin->email, 'password' => 'salah-total']);
        }

        // Percobaan ke-6 diblokir meskipun kata sandi benar.
        $this->post(route('login.attempt'), ['email' => $admin->email, 'password' => 'Rahasia123'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertStringContainsString(
            'Terlalu banyak percobaan',
            session('errors')->first('email')
        );
    }

    public function test_logout_menghapus_sesi_dan_mengarahkan_ke_halaman_login(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('logout'))->assertRedirect(route('login'));

        $this->assertGuest();
        $this->get('/admin')->assertRedirect(route('login'));

        $user = $this->regularUser();
        $this->actingAs($user)->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
        $this->get(route('home'))->assertRedirect(route('login'));
    }

    public function test_halaman_admin_tidak_disimpan_di_cache(): void
    {
        $response = $this->actingAs($this->admin())->get(route('admin.dashboard'));

        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
    }

    public function test_header_keamanan_terpasang(): void
    {
        $this->get(route('login'))
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN');
    }

    public function test_admin_dapat_memperbarui_profil(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->put(route('admin.profile.update'), ['name' => 'Nama Baru', 'email' => 'baru@retrotech.test'])
            ->assertRedirect(route('admin.profile.edit'));

        $this->assertDatabaseHas('users', ['id' => $admin->id, 'name' => 'Nama Baru', 'email' => 'baru@retrotech.test']);
    }

    public function test_profil_menolak_email_yang_sudah_dipakai(): void
    {
        $lain = $this->regularUser();

        $this->actingAs($this->admin())
            ->put(route('admin.profile.update'), ['name' => 'X', 'email' => $lain->email])
            ->assertSessionHasErrors('email');
    }

    public function test_ganti_kata_sandi_butuh_kata_sandi_lama_yang_benar(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->put(route('admin.profile.password'), [
                'current_password' => 'bukan-yang-benar',
                'password' => 'SandiBaru123',
                'password_confirmation' => 'SandiBaru123',
            ])
            ->assertSessionHasErrors('current_password');
    }

    public function test_ganti_kata_sandi_berhasil_dan_tersimpan_ter_hash(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->put(route('admin.profile.password'), [
                'current_password' => 'Rahasia123',
                'password' => 'SandiBaru123',
                'password_confirmation' => 'SandiBaru123',
            ])
            ->assertSessionHasNoErrors();

        $admin->refresh();
        $this->assertNotSame('SandiBaru123', $admin->password);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('SandiBaru123', $admin->password));
    }

    public function test_kata_sandi_baru_harus_memenuhi_aturan(): void
    {
        $this->actingAs($this->admin())
            ->put(route('admin.profile.password'), [
                'current_password' => 'Rahasia123',
                'password' => 'hurufsaja',
                'password_confirmation' => 'hurufsaja',
            ])
            ->assertSessionHasErrors('password');
    }

    public function test_is_admin_dan_role_tidak_bisa_diubah_lewat_mass_assignment(): void
    {
        $user = new User(['name' => 'A', 'email' => 'a@a.test', 'password' => 'x', 'is_admin' => true, 'role' => 'admin']);

        $this->assertFalse((bool) $user->is_admin);
        $this->assertNull($user->role);
        $this->assertFalse($user->isAdmin());
    }

    public function test_dashboard_menampilkan_aktivitas_dari_database(): void
    {
        $admin = $this->admin();
        ActivityLog::create(['user_id' => $admin->id, 'action' => 'logout', 'ip_address' => '127.0.0.1']);

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertSee('Keluar');
    }

    public function test_seeder_membuat_akun_admin_dan_user_dengan_role_masing_masing(): void
    {
        config([
            'retrotech.admin' => ['name' => 'Admin Test', 'email' => 'admin-seed@spk.test', 'password' => 'password123'],
            'retrotech.user' => ['name' => 'User Test', 'email' => 'user-seed@spk.test', 'password' => 'password123'],
        ]);

        $this->seed([\Database\Seeders\AdminSeeder::class, \Database\Seeders\UserSeeder::class]);

        $admin = User::where('email', 'admin-seed@spk.test')->firstOrFail();
        $user = User::where('email', 'user-seed@spk.test')->firstOrFail();

        $this->assertTrue($admin->isAdmin());
        $this->assertSame(User::ROLE_ADMIN, $admin->role);
        $this->assertTrue($user->isUser());
        $this->assertFalse($user->isAdmin());
        $this->assertSame(User::ROLE_USER, $user->role);
    }
}
