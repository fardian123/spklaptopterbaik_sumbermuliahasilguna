<?php

namespace Tests\Feature;

use App\Models\PriceCategoryMap;
use App\Models\User;
use Database\Seeders\PriceCategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PriceCategoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PriceCategorySeeder::class);
    }

    private function map(string $name): PriceCategoryMap
    {
        return PriceCategoryMap::where('name', $name)->firstOrFail();
    }

    private function asAdmin(): void
    {
        $this->actingAs(User::factory()->admin()->create());
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $map = $this->map('Murah');

        $this->get(route('admin.price-categories.index'))->assertRedirect(route('login'));
        $this->put(route('admin.price-categories.update', $map), [])->assertRedirect(route('login'));
    }

    public function test_halaman_menampilkan_kategori_dan_peringatan_belum_ditinjau(): void
    {
        $this->asAdmin();

        $this->get(route('admin.price-categories.index'))->assertOk()
            ->assertSee('Sangat Murah (< Rp 5 Jt)')
            ->assertSee('5 kategori belum ditinjau');
    }

    public function test_interval_valid_disimpan_dan_dicatat(): void
    {
        $this->asAdmin();
        $map = $this->map('Sangat Mahal');

        $this->put(route('admin.price-categories.update', $map), [
            '_row' => $map->id, 'min_price' => 20000000, 'max_price' => '', 'is_reviewed' => '1',
        ])->assertRedirect(route('admin.price-categories.index'))->assertSessionHas('status');

        $map->refresh();
        $this->assertSame(20000000, $map->min_price);
        $this->assertNull($map->max_price);
        $this->assertTrue($map->is_reviewed);
        $this->assertDatabaseHas('activity_logs', ['action' => 'price_category.updated']);
    }

    public function test_rentang_bertumpukan_ditolak(): void
    {
        $this->asAdmin();
        $map = $this->map('Sangat Mahal');

        $this->put(route('admin.price-categories.update', $map), ['_row' => $map->id, 'min_price' => 17000000, 'max_price' => ''])
            ->assertSessionHasErrors('min_price');

        $this->assertSame(18000000, $map->fresh()->min_price);
    }

    public function test_batas_atas_tidak_boleh_kurang_dari_atau_sama_dengan_batas_bawah(): void
    {
        $this->asAdmin();
        $map = $this->map('Murah');

        $this->put(route('admin.price-categories.update', $map), ['_row' => $map->id, 'min_price' => 5000000, 'max_price' => 5000000])
            ->assertSessionHasErrors('max_price');

        $this->assertSame(8000000, $map->fresh()->max_price);
    }

    public function test_batas_bawah_negatif_atau_bukan_angka_ditolak(): void
    {
        $this->asAdmin();
        $map = $this->map('Murah');

        $this->put(route('admin.price-categories.update', $map), ['_row' => $map->id, 'min_price' => -1, 'max_price' => 8000000])
            ->assertSessionHasErrors('min_price');
        $this->put(route('admin.price-categories.update', $map), ['_row' => $map->id, 'min_price' => 'abc', 'max_price' => 8000000])
            ->assertSessionHasErrors('min_price');
    }
}