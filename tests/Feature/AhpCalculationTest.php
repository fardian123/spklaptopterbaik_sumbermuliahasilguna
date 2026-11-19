<?php

namespace Tests\Feature;

use App\Models\AhpCalculation;
use App\Models\Criterion;
use App\Models\User;
use App\Models\WeightSet;
use App\Services\Weights\WeightService;
use Database\Seeders\CriteriaSeeder;
use Database\Seeders\PriceCategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AhpCalculationTest extends TestCase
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

    /** @return list<int> */
    private function ids(): array
    {
        return Criterion::active()->ordered()->pluck('id')->all();
    }

    /** Menonaktifkan semua kriteria kecuali $count pertama; mengembalikan id yang dipertahankan. */
    private function keepFirst(int $count): array
    {
        $keep = array_slice($this->ids(), 0, $count);
        Criterion::whereNotIn('id', $keep)->update(['is_active' => false]);

        return $keep;
    }

    private function cmp(array $ids, string $value = '1'): array
    {
        $cmp = [];
        foreach ($ids as $i => $a) {
            foreach ($ids as $j => $b) {
                if ($i < $j) {
                    $cmp[$a][$b] = $value;
                }
            }
        }

        return $cmp;
    }

    /** Matriks konsisten 3x3: bobot 4/7, 2/7, 1/7. */
    private function consistentCmp(array $ids): array
    {
        [$a, $b, $c] = $ids;

        return [$a => [$b => '2', $c => '4'], $b => [$c => '2']];
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get(route('admin.ahp.index'))->assertRedirect(route('login'));
        $this->post(route('admin.ahp.calculate'), [])->assertRedirect(route('login'));
    }

    public function test_halaman_menampilkan_matriks_kriteria_aktif(): void
    {
        $this->signIn();

        $this->get(route('admin.ahp.index'))
            ->assertOk()
            ->assertSee('Hitung AHP')
            ->assertSee('C1')
            ->assertSee('C6');
    }

    public function test_semua_perbandingan_sama_memberi_bobot_sama(): void
    {
        $this->signIn();

        $this->post(route('admin.ahp.calculate'), ['cmp' => $this->cmp($this->ids())])->assertSessionHasNoErrors();

        $calculation = AhpCalculation::with('weights')->firstOrFail();
        $this->assertTrue($calculation->is_consistent);
        $this->assertEqualsWithDelta(0, $calculation->cr, 1e-9);
        $this->assertCount(6, $calculation->weights);
        foreach ($calculation->weights as $weight) {
            $this->assertEqualsWithDelta(1 / 6, $weight->weight, 1e-4);
            $this->assertSame(1, $weight->rank);
        }
        $this->assertDatabaseHas('activity_logs', ['action' => 'ahp.calculated']);
    }

    public function test_pasangan_yang_kosong_ditolak(): void
    {
        $this->signIn();
        $ids = $this->ids();
        $cmp = $this->cmp($ids);
        unset($cmp[$ids[0]][$ids[1]]);

        $this->post(route('admin.ahp.calculate'), ['cmp' => $cmp])
            ->assertSessionHasErrors("cmp.{$ids[0]}.{$ids[1]}");

        $this->assertDatabaseCount('ahp_calculations', 0);
    }

    public function test_nilai_di_luar_skala_saaty_ditolak(): void
    {
        $this->signIn();
        $ids = $this->ids();
        $cmp = $this->cmp($ids);
        $cmp[$ids[0]][$ids[1]] = '10';

        $this->post(route('admin.ahp.calculate'), ['cmp' => $cmp])
            ->assertSessionHasErrors("cmp.{$ids[0]}.{$ids[1]}");

        $this->assertDatabaseCount('ahp_calculations', 0);
    }

    public function test_menghitung_ahp_tidak_mengubah_bobot_aktif(): void
    {
        $this->signIn();
        $ids = $this->ids();
        $manual = app(WeightService::class)->saveManual(
            array_combine($ids, [0.3, 0.2, 0.15, 0.15, 0.1, 0.1]), null, null
        );

        $this->post(route('admin.ahp.calculate'), ['cmp' => $this->cmp($ids, '3')]);

        $this->assertDatabaseCount('weight_sets', 1);
        $this->assertSame($manual->id, WeightSet::active()->firstOrFail()->id);
    }

    public function test_hasil_konsisten_bisa_diterapkan_dan_menggantikan_bobot_aktif(): void
    {
        $this->signIn();
        $ids = $this->keepFirst(3);
        $manual = app(WeightService::class)->saveManual(array_combine($ids, [0.5, 0.3, 0.2]), null, null);

        $this->post(route('admin.ahp.calculate'), ['cmp' => $this->consistentCmp($ids)]);
        $calculation = AhpCalculation::firstOrFail();
        $this->assertTrue($calculation->is_consistent);
        $this->assertSame($manual->id, WeightSet::active()->firstOrFail()->id);

        $this->post(route('admin.ahp.apply', $calculation))->assertRedirect(route('admin.weights.index'));

        $active = WeightSet::active()->firstOrFail();
        $this->assertSame('ahp', $active->source);
        $this->assertSame($calculation->id, $active->ahp_calculation_id);
        $this->assertEqualsWithDelta(4 / 7, $active->items->firstWhere('criterion_id', $ids[0])->weight, 1e-6);
        $this->assertFalse($manual->fresh()->is_active);
        $this->assertSame(1, WeightSet::active()->count());
        $this->assertDatabaseHas('activity_logs', ['action' => 'weights.ahp_applied']);
    }

    public function test_hasil_tidak_konsisten_tidak_boleh_diterapkan(): void
    {
        $this->signIn();
        [$a, $b, $c] = $this->keepFirst(3);

        $this->post(route('admin.ahp.calculate'), ['cmp' => [$a => [$b => '9', $c => '1/9'], $b => [$c => '9']]]);
        $calculation = AhpCalculation::firstOrFail();
        $this->assertFalse($calculation->is_consistent);

        $this->post(route('admin.ahp.apply', $calculation))->assertSessionHas('error');

        $this->assertDatabaseCount('weight_sets', 0);
    }

    public function test_hasil_tidak_bisa_diterapkan_bila_daftar_kriteria_berubah(): void
    {
        $this->signIn();
        $ids = $this->keepFirst(3);
        $this->post(route('admin.ahp.calculate'), ['cmp' => $this->consistentCmp($ids)]);
        $calculation = AhpCalculation::firstOrFail();

        Criterion::where('code', 'C4')->update(['is_active' => true]);

        $this->post(route('admin.ahp.apply', $calculation))->assertSessionHas('error');

        $this->assertDatabaseCount('weight_sets', 0);
    }

    public function test_satu_kriteria_aktif_menghasilkan_bobot_satu(): void
    {
        $this->signIn();
        $this->keepFirst(1);

        $this->post(route('admin.ahp.calculate'), [])->assertSessionHasNoErrors();

        $calculation = AhpCalculation::with('weights')->firstOrFail();
        $this->assertTrue($calculation->is_consistent);
        $this->assertCount(1, $calculation->weights);
        $this->assertEqualsWithDelta(1.0, $calculation->weights->first()->weight, 1e-9);
    }

    public function test_halaman_hasil_menampilkan_status_konsistensi(): void
    {
        $this->signIn();
        $this->post(route('admin.ahp.calculate'), ['cmp' => $this->cmp($this->ids())]);
        $calculation = AhpCalculation::firstOrFail();

        $this->get(route('admin.ahp.show', $calculation))
            ->assertOk()
            ->assertSee('Konsisten')
            ->assertDontSee('Tidak konsisten')
            ->assertSee('Terapkan bobot AHP');
    }

    public function test_kriteria_yang_dipakai_riwayat_bobot_tidak_bisa_dihapus(): void
    {
        $this->signIn();
        app(WeightService::class)->saveManual(
            array_combine($this->ids(), [0.3, 0.2, 0.15, 0.15, 0.1, 0.1]), null, null
        );
        $c1 = Criterion::where('code', 'C1')->firstOrFail();

        $this->delete(route('admin.criteria.destroy', $c1))->assertSessionHas('error');

        $this->assertDatabaseHas('criteria', ['code' => 'C1']);
    }
}