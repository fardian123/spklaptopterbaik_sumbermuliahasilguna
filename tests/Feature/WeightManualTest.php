<?php

namespace Tests\Feature;

use App\Models\Criterion;
use App\Models\User;
use App\Models\WeightSet;
use Database\Seeders\CriteriaSeeder;
use Database\Seeders\PriceCategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WeightManualTest extends TestCase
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

    private function weights(array $values = [0.3, 0.2, 0.15, 0.15, 0.1, 0.1]): array
    {
        return array_combine($this->ids(), $values);
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get(route('admin.weights.index'))->assertRedirect(route('login'));
        $this->post(route('admin.weights.manual'), ['weights' => $this->weights()])->assertRedirect(route('login'));
    }

    public function test_halaman_menampilkan_kriteria_dan_status_belum_ada_bobot(): void
    {
        $this->signIn();

        $this->get(route('admin.weights.index'))
            ->assertOk()
            ->assertSee('Belum ada bobot aktif')
            ->assertSee('C1')
            ->assertSee('C6');
    }

    public function test_bobot_valid_disimpan_dan_diaktifkan(): void
    {
        $this->signIn();

        $this->post(route('admin.weights.manual'), ['weights' => $this->weights(), 'note' => 'Uji'])
            ->assertRedirect(route('admin.weights.index'));

        $set = WeightSet::firstOrFail();
        $this->assertTrue($set->is_active);
        $this->assertSame('manual', $set->source);
        $this->assertSame('Uji', $set->note);
        $this->assertCount(6, $set->items);
        $this->assertEqualsWithDelta(1.0, $set->items->sum('weight'), 1e-6);
        $this->assertDatabaseHas('activity_logs', ['action' => 'weights.manual_saved']);
    }

    public function test_koma_desimal_diterima(): void
    {
        $this->signIn();
        $ids = $this->ids();
        $input = [];
        foreach ($ids as $i => $id) {
            $input[$id] = ['0,5', '0,25', '0,25', '0', '0', '0'][$i];
        }

        $this->post(route('admin.weights.manual'), ['weights' => $input])->assertSessionHasNoErrors();

        $this->assertEqualsWithDelta(0.5, WeightSet::firstOrFail()->items->firstWhere('criterion_id', $ids[0])->weight, 1e-9);
    }

    public function test_total_bukan_satu_ditolak(): void
    {
        $this->signIn();

        $this->post(route('admin.weights.manual'), ['weights' => $this->weights([0.3, 0.2, 0.15, 0.15, 0.1, 0.2])])
            ->assertSessionHasErrors('weights');

        $this->assertDatabaseCount('weight_sets', 0);
    }

    public function test_bobot_negatif_ditolak(): void
    {
        $this->signIn();
        $ids = $this->ids();

        $this->post(route('admin.weights.manual'), ['weights' => $this->weights([-0.1, 0.4, 0.2, 0.2, 0.15, 0.15])])
            ->assertSessionHasErrors("weights.{$ids[0]}");

        $this->assertDatabaseCount('weight_sets', 0);
    }

    public function test_kriteria_yang_tidak_diisi_ditolak(): void
    {
        $this->signIn();
        $weights = $this->weights();
        $missing = array_key_last($weights);
        unset($weights[$missing]);

        $this->post(route('admin.weights.manual'), ['weights' => $weights])
            ->assertSessionHasErrors("weights.{$missing}");
    }

    public function test_bobot_bukan_angka_ditolak(): void
    {
        $this->signIn();
        $weights = $this->weights();
        $first = array_key_first($weights);
        $weights[$first] = 'abc';

        $this->post(route('admin.weights.manual'), ['weights' => $weights])
            ->assertSessionHasErrors("weights.{$first}");
    }

    public function test_simpan_baru_menonaktifkan_bobot_aktif_sebelumnya(): void
    {
        $this->signIn();

        $this->post(route('admin.weights.manual'), ['weights' => $this->weights()]);
        $this->post(route('admin.weights.manual'), ['weights' => $this->weights([0.2, 0.2, 0.2, 0.2, 0.1, 0.1])]);

        $this->assertDatabaseCount('weight_sets', 2);
        $this->assertSame(1, WeightSet::active()->count());
        $this->assertEqualsWithDelta(0.2, WeightSet::active()->firstOrFail()->items->first()->weight, 1e-9);
    }

    public function test_normalisasi_mengisi_ulang_form_tanpa_menyimpan(): void
    {
        $this->signIn();
        $ids = $this->ids();

        $this->post(route('admin.weights.normalize'), ['weights' => $this->weights([3, 2, 1.5, 1.5, 1, 1])])
            ->assertRedirect(route('admin.weights.index'))
            ->assertSessionHasInput("weights.{$ids[0]}", '0.3');

        $this->assertDatabaseCount('weight_sets', 0);
    }
}