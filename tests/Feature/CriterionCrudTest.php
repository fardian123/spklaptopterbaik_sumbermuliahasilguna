<?php

namespace Tests\Feature;

use App\Models\Alternative;
use App\Models\AlternativeCriterionValue;
use App\Models\Criterion;
use App\Models\CriterionValueMap;
use App\Models\User;
use App\Services\Criteria\AlternativeValueService;
use Database\Seeders\CriteriaSeeder;
use Database\Seeders\PriceCategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CriterionCrudTest extends TestCase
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

    private function criterion(string $code): Criterion
    {
        return Criterion::where('code', $code)->firstOrFail();
    }

    private function valueOf(Alternative $alternative, string $code): ?float
    {
        return AlternativeCriterionValue::where('alternative_id', $alternative->id)
            ->where('criterion_id', $this->criterion($code)->id)->first()?->value;
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get(route('admin.criteria.index'))->assertRedirect(route('login'));
    }

    public function test_daftar_menampilkan_enam_kriteria_awal(): void
    {
        $this->signIn();

        $response = $this->get(route('admin.criteria.index'))->assertOk();
        foreach (['C1', 'C2', 'C3', 'C4', 'C5', 'C6'] as $code) {
            $response->assertSee($code);
        }
    }

    public function test_admin_dapat_menambah_kriteria_dan_nilai_alternatif_dibuat(): void
    {
        $this->signIn();
        $alternative = Alternative::factory()->create();

        $this->post(route('admin.criteria.store'), [
            'code' => 'C7', 'name' => 'Berat', 'type' => 'cost', 'source_attribute' => 'manual', 'is_active' => 1,
        ])->assertRedirect(route('admin.criteria.index'));

        $c7 = $this->criterion('C7');
        $this->assertDatabaseHas('alternative_criteria_values', [
            'alternative_id' => $alternative->id, 'criterion_id' => $c7->id, 'value' => null,
        ]);
    }

    public function test_kode_kriteria_harus_unik_dan_berformat_benar(): void
    {
        $this->signIn();
        $base = ['name' => 'X', 'type' => 'benefit', 'source_attribute' => 'manual'];

        $this->post(route('admin.criteria.store'), $base + ['code' => 'C1'])->assertSessionHasErrors('code');
        $this->post(route('admin.criteria.store'), $base + ['code' => 'C 9!'])->assertSessionHasErrors('code');
    }

    public function test_perubahan_kriteria_tercatat_di_riwayat(): void
    {
        $this->signIn();
        $c1 = $this->criterion('C1');

        $this->put(route('admin.criteria.update', $c1), [
            'code' => 'C1', 'name' => 'Harga baru', 'type' => 'benefit', 'source_attribute' => 'price_category', 'is_active' => 1,
        ])->assertRedirect(route('admin.criteria.index'));

        $this->assertDatabaseHas('criteria', ['id' => $c1->id, 'name' => 'Harga baru']);
        $this->assertDatabaseHas('activity_logs', ['action' => 'criterion.updated']);
    }

    public function test_toggle_mengubah_status_aktif(): void
    {
        $this->signIn();
        $c2 = $this->criterion('C2');

        $this->patch(route('admin.criteria.toggle', $c2));
        $this->assertFalse($c2->fresh()->is_active);

        $this->patch(route('admin.criteria.toggle', $c2));
        $this->assertTrue($c2->fresh()->is_active);
    }

    public function test_hapus_kriteria_menghapus_nilainya(): void
    {
        $this->signIn();
        $alternative = Alternative::factory()->create();
        app(AlternativeValueService::class)->sync($alternative);
        $c6 = $this->criterion('C6');

        $this->delete(route('admin.criteria.destroy', $c6))->assertRedirect(route('admin.criteria.index'));

        $this->assertDatabaseMissing('criteria', ['code' => 'C6']);
        $this->assertDatabaseMissing('alternative_criteria_values', ['criterion_id' => $c6->id]);
    }

    public function test_pemetaan_wajib_mengisi_kolom_sesuai_jenis(): void
    {
        $this->signIn();

        $this->post(route('admin.criteria.maps.store', $this->criterion('C1')), ['score' => 3])
            ->assertSessionHasErrors('match_text');

        $this->post(route('admin.criteria.maps.store', $this->criterion('C3')), ['match_text' => 'x', 'score' => 1])
            ->assertSessionHasErrors('match_number');
    }

    public function test_menambah_pemetaan_menghitung_ulang_nilai_alternatif(): void
    {
        $this->signIn();
        $alternative = Alternative::factory()->create(['processor' => 'Core Baru X']);
        app(AlternativeValueService::class)->sync($alternative);
        $this->assertNull($this->valueOf($alternative, 'C2'));

        $this->post(route('admin.criteria.maps.store', $this->criterion('C2')), [
            'match_text' => 'Core Baru X', 'score' => 3,
        ])->assertRedirect();

        $this->assertEquals(3, $this->valueOf($alternative, 'C2'));
    }

    public function test_mengubah_skor_pemetaan_menghitung_ulang_nilai(): void
    {
        $this->signIn();
        $alternative = Alternative::factory()->create(['price_category' => 'Mahal (Rp 12 Jt - Rp 18 Jt)']);
        app(AlternativeValueService::class)->sync($alternative);
        $this->assertEquals(2, $this->valueOf($alternative, 'C1'));

        $c1 = $this->criterion('C1');
        $map = CriterionValueMap::where('criterion_id', $c1->id)->where('match_text', 'Mahal (Rp 12 Jt - Rp 18 Jt)')->firstOrFail();

        $this->put(route('admin.criteria.maps.update', [$c1, $map]), [
            'match_text' => 'Mahal (Rp 12 Jt - Rp 18 Jt)', 'score' => 4,
        ])->assertRedirect();

        $this->assertEquals(4, $this->valueOf($alternative, 'C1'));
    }

    public function test_kriteria_manual_tidak_punya_pemetaan(): void
    {
        $this->signIn();
        $manual = Criterion::create(['code' => 'C8', 'name' => 'Manual', 'type' => 'benefit', 'source_attribute' => 'manual']);

        $this->post(route('admin.criteria.maps.store', $manual), ['match_text' => 'a', 'score' => 1])->assertForbidden();
    }

    public function test_pemetaan_milik_kriteria_lain_tidak_bisa_diubah(): void
    {
        $this->signIn();
        $c1 = $this->criterion('C1');
        $mapOfC2 = CriterionValueMap::where('criterion_id', $this->criterion('C2')->id)->firstOrFail();

        $this->put(route('admin.criteria.maps.update', [$c1, $mapOfC2]), [
            'match_text' => 'Teks lain', 'score' => 1,
        ])->assertNotFound();
    }

    public function test_halaman_pemetaan_menampilkan_nilai_yang_belum_terpetakan(): void
    {
        $this->signIn();
        Alternative::factory()->create(['processor' => 'Prosesor Misterius']);

        $this->get(route('admin.criteria.maps.index', $this->criterion('C2')))
            ->assertOk()
            ->assertSee('Prosesor Misterius');
    }
}