<?php

namespace Tests\Feature;

use App\Models\Alternative;
use App\Models\Criterion;
use App\Services\Criteria\CriterionValueMapper;
use Database\Seeders\CriteriaSeeder;
use Database\Seeders\PriceCategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CriterionValueMapperTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([PriceCategorySeeder::class, CriteriaSeeder::class]);
    }

    private function score(string $code, array $attributes): ?float
    {
        $criterion = Criterion::with('valueMaps')->where('code', $code)->firstOrFail();

        return app(CriterionValueMapper::class)->score($criterion, Alternative::factory()->make($attributes));
    }

    public function test_harga_dipetakan_sesuai_skala_excel(): void
    {
        $this->assertEquals(5, $this->score('C1', ['price_category' => 'Sangat Murah (< Rp 5 Jt)']));
        $this->assertEquals(4, $this->score('C1', ['price_category' => 'Murah (Rp 5 Jt - Rp 8 Jt)']));
        $this->assertEquals(3, $this->score('C1', ['price_category' => 'Sedang (Rp 8 Jt - Rp 12 Jt)']));
        $this->assertEquals(2, $this->score('C1', ['price_category' => 'Mahal (Rp 12 Jt - Rp 18 Jt)']));
        $this->assertEquals(1, $this->score('C1', ['price_category' => 'Sangat Mahal (> Rp 18 Jt)']));
    }

    public function test_prosesor_gpu_dan_layar_dipetakan_sesuai_skala_excel(): void
    {
        $this->assertEquals(4, $this->score('C2', ['processor' => 'Core i7 / R7 / Ultra 7']));
        $this->assertEquals(2, $this->score('C2', ['processor' => 'Core i3 / R3']));
        $this->assertEquals(2, $this->score('C2', ['processor' => 'Core i3 / R3 / C3']));
        $this->assertEquals(1, $this->score('C5', ['gpu' => 'Integrated Intel / AMD']));
        $this->assertEquals(5, $this->score('C5', ['gpu' => 'NVIDIA RTX 4060 / 5060']));
        $this->assertEquals(4, $this->score('C6', ['screen' => '14.0" - 16.0" OLED / Touch']));
    }

    public function test_ram_memakai_ambang_minimum(): void
    {
        $this->assertEquals(1, $this->score('C3', ['ram_gb' => 4]));
        $this->assertEquals(2, $this->score('C3', ['ram_gb' => 8]));
        $this->assertEquals(3, $this->score('C3', ['ram_gb' => 16]));
        $this->assertEquals(3, $this->score('C3', ['ram_gb' => 24]));
        $this->assertEquals(4, $this->score('C3', ['ram_gb' => 32]));
        $this->assertEquals(4, $this->score('C3', ['ram_gb' => 64]));
        $this->assertNull($this->score('C3', ['ram_gb' => 2]));
    }

    public function test_storage_memakai_ambang_minimum(): void
    {
        $this->assertEquals(1, $this->score('C4', ['storage_gb' => 256]));
        $this->assertEquals(2, $this->score('C4', ['storage_gb' => 512]));
        $this->assertEquals(3, $this->score('C4', ['storage_gb' => 1024]));
        $this->assertNull($this->score('C4', ['storage_gb' => 128]));
    }

    public function test_pencocokan_teks_mengabaikan_spasi_huruf_dan_jenis_tanda_hubung(): void
    {
        $this->assertEquals(3, $this->score('C2', ['processor' => '  core i5  /  r5 / ULTRA 5 ']));
        $this->assertEquals(2, $this->score('C1', ['price_category' => "Mahal (Rp 12 Jt \u{2013} Rp 18 Jt)"]));
    }

    public function test_nilai_tidak_dikenal_dan_sumber_manual_menghasilkan_null(): void
    {
        $this->assertNull($this->score('C2', ['processor' => 'Prosesor Misterius']));

        $manual = new Criterion(['code' => 'C9', 'name' => 'Manual', 'type' => 'benefit', 'source_attribute' => 'manual']);
        $this->assertNull(app(CriterionValueMapper::class)->score($manual, Alternative::factory()->make()));
    }
}