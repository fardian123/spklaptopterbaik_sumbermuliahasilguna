<?php

namespace Tests\Feature;

use App\Models\Alternative;
use App\Models\User;
use Database\Seeders\CriteriaSeeder;
use Database\Seeders\PriceCategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AlternativeMappingHintTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([PriceCategorySeeder::class, CriteriaSeeder::class]);
    }

    private function payload(array $override = []): array
    {
        return array_merge([
            'code' => 'HINT-1', 'sku' => '88-000001', 'vendor' => 'ACER', 'product_title' => 'ACER NB HINT',
            'processor' => 'Core i5 / R5 / Ultra 5', 'ram_gb' => 16, 'storage_gb' => 512,
            'gpu' => 'Integrated Intel / AMD', 'screen' => '15.6" - 16.0" IPS / FHD',
            'price_category' => 'Murah (Rp 5 Jt - Rp 8 Jt)', 'target_segment' => 'Office / Profesional',
            'is_active' => '1', 'needs_review' => '0',
        ], $override);
    }

    public function test_halaman_error_menampilkan_kode_bukan_teks_blade(): void
    {
        $response = $this->get('/halaman-yang-tidak-ada')->assertNotFound();

        $response->assertSee('error_404.log');
        $this->assertStringNotContainsString('@yield', $response->getContent());
    }

    public function test_form_menyediakan_saran_dari_pemetaan(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->get(route('admin.alternatives.create'))->assertOk()
            ->assertSee('id="dl-processor"', false)
            ->assertSee('list="dl-processor"', false)
            ->assertSee('Core i5 / R5 / Ultra 5')
            ->assertSee('NVIDIA RTX 4060 / 5060');
    }

    public function test_prosesor_tidak_terpetakan_menghasilkan_peringatan(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->post(route('admin.alternatives.store'), $this->payload(['processor' => 'i3']))
            ->assertRedirect()
            ->assertSessionHas('status')
            ->assertSessionHas('warning', fn ($m) => str_contains($m, 'C2') && str_contains($m, 'belum terpetakan'));

        $alternative = Alternative::where('code', 'HINT-1')->firstOrFail();
        $this->assertNull($alternative->criterionValues()->whereHas('criterion', fn ($q) => $q->where('code', 'C2'))->first()->value);
    }

    public function test_data_lengkap_tidak_menghasilkan_peringatan(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->post(route('admin.alternatives.store'), $this->payload())
            ->assertRedirect()
            ->assertSessionHas('status')
            ->assertSessionMissing('warning');
    }
}