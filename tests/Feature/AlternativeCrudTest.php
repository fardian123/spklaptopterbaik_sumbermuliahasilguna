<?php

namespace Tests\Feature;

use App\Enums\TargetSegment;
use App\Models\Alternative;
use App\Models\AlternativeCriterionValue;
use App\Models\Criterion;
use App\Models\User;
use Database\Seeders\CriteriaSeeder;
use Database\Seeders\PriceCategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AlternativeCrudTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([PriceCategorySeeder::class, CriteriaSeeder::class]);
    }

    private function signIn(): void
    {
        $this->actingAs(User::factory()->admin()->create());
    }

    private function payload(array $override = []): array
    {
        return array_merge([
            'code' => 'A101',
            'vendor' => 'ACER',
            'product_title' => 'ACER NB TEST',
            'sku' => '99-000001',
            'processor' => 'Core i7 / R7 / Ultra 7',
            'ram_gb' => 32,
            'storage_gb' => 1024,
            'gpu' => 'NVIDIA RTX 4060 / 5060',
            'screen' => '14.0" - 16.0" OLED / Touch',
            'price_category' => 'Sangat Mahal (> Rp 18 Jt)',
            'actual_price' => null,
            'target_segment' => 'Gamer / High Performance',
            'is_active' => 1,
        ], $override);
    }

    private function row(Alternative $alternative, string $code): ?AlternativeCriterionValue
    {
        return AlternativeCriterionValue::where('alternative_id', $alternative->id)
            ->whereHas('criterion', fn ($q) => $q->where('code', $code))->first();
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get(route('admin.alternatives.index'))->assertRedirect(route('login'));
        $this->post(route('admin.alternatives.store'), $this->payload())->assertRedirect(route('login'));
    }

    public function test_admin_dapat_menambah_alternatif_dan_nilai_terhitung(): void
    {
        $this->signIn();

        $this->post(route('admin.alternatives.store'), $this->payload())->assertRedirect();

        $alternative = Alternative::where('code', 'A101')->firstOrFail();
        $this->assertSame(TargetSegment::Gamer, $alternative->target_segment);
        $expected = ['C1' => 1, 'C2' => 4, 'C3' => 4, 'C4' => 3, 'C5' => 5, 'C6' => 4];
        foreach ($expected as $code => $value) {
            $this->assertEquals($value, $this->row($alternative, $code)->value, "Nilai {$code}");
            $this->assertSame('auto', $this->row($alternative, $code)->source);
        }
    }

    public function test_segmen_di_luar_lima_pilihan_ditolak(): void
    {
        $this->signIn();

        $this->post(route('admin.alternatives.store'), $this->payload(['target_segment' => 'Gaming']))
            ->assertSessionHasErrors('target_segment');
        $this->assertDatabaseMissing('alternatives', ['code' => 'A101']);
    }

    public function test_kode_dan_sku_harus_unik(): void
    {
        $this->signIn();
        Alternative::factory()->create(['code' => 'A101', 'sku' => '99-000001']);

        $this->post(route('admin.alternatives.store'), $this->payload())
            ->assertSessionHasErrors(['code', 'sku']);
    }

    public function test_kategori_harga_tidak_dikenal_ditolak(): void
    {
        $this->signIn();

        $this->post(route('admin.alternatives.store'), $this->payload(['price_category' => 'Murah Banget']))
            ->assertSessionHasErrors('price_category');
    }

    public function test_override_manual_dipertahankan_dan_bisa_dikembalikan(): void
    {
        $this->signIn();
        $c1 = Criterion::where('code', 'C1')->firstOrFail();

        $this->post(route('admin.alternatives.store'), $this->payload(['manual' => [$c1->id => '5']]));
        $alternative = Alternative::where('code', 'A101')->firstOrFail();
        $this->assertEquals(5, $this->row($alternative, 'C1')->value);
        $this->assertSame('manual', $this->row($alternative, 'C1')->source);

        // Tanpa kunci manual: override dipertahankan, nilai otomatis lain tetap dihitung ulang.
        $this->put(route('admin.alternatives.update', $alternative), $this->payload(['ram_gb' => 8]));
        $this->assertEquals(5, $this->row($alternative, 'C1')->value);
        $this->assertEquals(2, $this->row($alternative, 'C3')->value);

        // Override dikosongkan: kembali mengikuti pemetaan otomatis.
        $this->put(route('admin.alternatives.update', $alternative), $this->payload(['ram_gb' => 8, 'manual' => [$c1->id => '']]));
        $this->assertEquals(1, $this->row($alternative, 'C1')->value);
        $this->assertSame('auto', $this->row($alternative, 'C1')->source);
    }

    public function test_ubah_atribut_menghitung_ulang_nilai_otomatis(): void
    {
        $this->signIn();
        $this->post(route('admin.alternatives.store'), $this->payload());
        $alternative = Alternative::where('code', 'A101')->firstOrFail();

        $this->put(route('admin.alternatives.update', $alternative), $this->payload([
            'gpu' => 'Integrated Intel / AMD', 'price_category' => 'Murah (Rp 5 Jt - Rp 8 Jt)',
        ]));

        $this->assertEquals(1, $this->row($alternative, 'C5')->value);
        $this->assertEquals(4, $this->row($alternative, 'C1')->value);
    }

    public function test_hapus_alternatif_menghapus_nilainya(): void
    {
        $this->signIn();
        $this->post(route('admin.alternatives.store'), $this->payload());
        $alternative = Alternative::where('code', 'A101')->firstOrFail();

        $this->delete(route('admin.alternatives.destroy', $alternative))->assertRedirect(route('admin.alternatives.index'));

        $this->assertDatabaseMissing('alternatives', ['code' => 'A101']);
        $this->assertDatabaseMissing('alternative_criteria_values', ['alternative_id' => $alternative->id]);
    }

    public function test_filter_segmen_dan_pencarian_di_daftar(): void
    {
        $this->signIn();
        Alternative::factory()->create(['code' => 'GAMER1', 'sku' => '11-000001', 'target_segment' => TargetSegment::Gamer]);
        Alternative::factory()->create(['code' => 'OFFICE1', 'sku' => '22-000002', 'target_segment' => TargetSegment::Office]);

        $this->get(route('admin.alternatives.index', ['segment' => 'Gamer / High Performance']))
            ->assertOk()->assertSee('GAMER1')->assertDontSee('OFFICE1');

        $this->get(route('admin.alternatives.index', ['q' => '22-000002']))
            ->assertOk()->assertSee('OFFICE1')->assertDontSee('GAMER1');
    }

    public function test_preview_mengembalikan_nilai_kriteria(): void
    {
        $this->signIn();

        $response = $this->postJson(route('admin.alternatives.preview'), [
            'price_category' => 'Mahal (Rp 12 Jt - Rp 18 Jt)',
            'processor' => 'Prosesor Misterius',
            'ram_gb' => 16,
            'storage_gb' => 512,
            'gpu' => 'NVIDIA RTX 3050 / 2050',
            'screen' => '14.0" WUXGA / IPS',
        ])->assertOk()->assertJsonStructure(['values' => [['id', 'code', 'value']]]);

        $values = collect($response->json('values'))->keyBy('code');
        $this->assertEquals(2, $values['C1']['value']);
        $this->assertNull($values['C2']['value']);
        $this->assertEquals(3, $values['C3']['value']);
        $this->assertEquals(2, $values['C4']['value']);
        $this->assertEquals(3, $values['C5']['value']);
        $this->assertEquals(2, $values['C6']['value']);
    }

    public function test_nilai_tidak_terpetakan_ditandai_belum_lengkap(): void
    {
        $this->signIn();
        $this->post(route('admin.alternatives.store'), $this->payload(['processor' => 'Prosesor Misterius']));
        $alternative = Alternative::where('code', 'A101')->firstOrFail();

        $this->assertNull($this->row($alternative, 'C2')->value);
        $this->get(route('admin.alternatives.show', $alternative))->assertOk()->assertSee('belum lengkap');
    }

    public function test_sku_tidak_ikut_serialisasi_model(): void
    {
        $array = Alternative::factory()->make(['needs_review' => true, 'review_note' => 'rahasia'])->toArray();

        $this->assertArrayNotHasKey('sku', $array);
        $this->assertArrayNotHasKey('needs_review', $array);
        $this->assertArrayNotHasKey('review_note', $array);
    }

    public function test_pembaruan_menyimpan_status_tinjauan(): void
    {
        $this->signIn();

        $this->post(route('admin.alternatives.store'), $this->payload(['needs_review' => 1, 'review_note' => 'RAM tidak cocok dengan judul']));

        $this->assertDatabaseHas('alternatives', [
            'code' => 'A101', 'needs_review' => true, 'review_note' => 'RAM tidak cocok dengan judul',
        ]);
    }

    public function test_admin_dapat_menyimpan_dan_memperbarui_stok(): void
    {
        $this->signIn();

        $this->post(route('admin.alternatives.store'), $this->payload(['stock' => 15]))
            ->assertRedirect();

        $alternative = Alternative::where('code', 'A101')->firstOrFail();
        $this->assertSame(15, $alternative->stock);
        $this->get(route('admin.alternatives.show', $alternative))->assertOk()->assertSee('15 unit');

        $this->put(route('admin.alternatives.update', $alternative), $this->payload(['stock' => 0]))
            ->assertRedirect();

        $this->assertSame(0, $alternative->fresh()->stock);
        $this->get(route('admin.alternatives.index'))->assertOk()->assertSee('Stok habis');
    }

    public function test_stok_negatif_atau_bukan_bilangan_bulat_ditolak(): void
    {
        $this->signIn();

        $this->post(route('admin.alternatives.store'), $this->payload(['stock' => -1]))
            ->assertSessionHasErrors('stock');
        $this->post(route('admin.alternatives.store'), $this->payload(['stock' => 'abc']))
            ->assertSessionHasErrors('stock');
    }

    public function test_alternative_seeder_memuat_data_excel_dan_mengisi_stok_bawaan(): void
    {
        $this->seed(\Database\Seeders\AlternativeSeeder::class);

        $this->assertDatabaseCount('alternatives', 100);
        $first = Alternative::where('code', 'A1')->firstOrFail();
        $this->assertSame(0, $first->stock);
    }
}