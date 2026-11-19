<?php

namespace Tests\Feature;

use App\Models\Alternative;
use App\Models\Criterion;
use App\Models\SawResult;
use App\Models\SawRun;
use App\Models\User;
use App\Services\Criteria\AlternativeValueService;
use App\Services\Saw\SawService;
use App\Services\Weights\WeightService;
use Database\Seeders\CriteriaSeeder;
use Database\Seeders\PriceCategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SawRunTest extends TestCase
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

    private function setWeights(array $values = [0.3, 0.2, 0.15, 0.15, 0.1, 0.1]): void
    {
        app(WeightService::class)->saveManual(array_combine($this->ids(), $values), null, null);
    }

    private function makeAlt(string $code, array $override = []): Alternative
    {
        $alternative = Alternative::factory()->create(array_merge([
            'code' => $code,
            'sku' => 'sku-'.$code,
            'target_segment' => 'Office / Profesional',
            'is_active' => true,
        ], $override));

        app(AlternativeValueService::class)->sync($alternative);

        return $alternative;
    }

    /** Skor tertinggi di semua kriteria: nilai 4,4,4,3,5,4. */
    private function strong(string $code = 'LAP-X', array $override = []): Alternative
    {
        return $this->makeAlt($code, array_merge([
            'price_category' => 'Murah (Rp 5 Jt - Rp 8 Jt)',
            'processor' => 'Core i7 / R7 / Ultra 7',
            'ram_gb' => 32,
            'storage_gb' => 1024,
            'gpu' => 'NVIDIA RTX 4060 / 5060',
            'screen' => '14.0" - 16.0" OLED / Touch',
            'target_segment' => 'Gamer / High Performance',
        ], $override));
    }

    /** Nilai terendah di semua kriteria: 1,1,1,1,1,1. */
    private function weak(string $code = 'LAP-Y', array $override = []): Alternative
    {
        return $this->makeAlt($code, array_merge([
            'price_category' => 'Sangat Mahal (> Rp 18 Jt)',
            'processor' => 'Intel N-Series / Celeron',
            'ram_gb' => 4,
            'storage_gb' => 256,
            'gpu' => 'Integrated Intel / AMD',
            'screen' => '14.0" HD / FHD',
        ], $override));
    }

    private function resultOf(SawRun $run, string $code): SawResult
    {
        return SawResult::where('saw_run_id', $run->id)->where('alternative_code', $code)->firstOrFail();
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get(route('admin.saw.index'))->assertRedirect(route('login'));
        $this->post(route('admin.saw.run'))->assertRedirect(route('login'));
        $this->get(route('admin.ranking.index'))->assertRedirect(route('login'));
    }

    public function test_tidak_bisa_berjalan_tanpa_bobot_aktif(): void
    {
        $this->signIn();
        $this->strong();

        $this->post(route('admin.saw.run'))->assertSessionHas('error');

        $this->assertDatabaseCount('saw_runs', 0);
    }

    public function test_tidak_bisa_berjalan_bila_bobot_tidak_cocok_dengan_kriteria_aktif(): void
    {
        $this->signIn();
        $this->setWeights();
        $this->strong();
        Criterion::where('code', 'C6')->update(['is_active' => false]);

        $this->post(route('admin.saw.run'))->assertSessionHas('error');

        $this->assertDatabaseCount('saw_runs', 0);
    }

    public function test_menghitung_menyimpan_skor_peringkat_dan_rincian(): void
    {
        $this->signIn();
        $this->setWeights();
        $this->strong();
        $this->weak();

        $this->post(route('admin.saw.run'))->assertSessionHasNoErrors();

        $run = SawRun::firstOrFail();
        $this->assertSame(2, $run->alternatives_count);
        $this->assertSame(0, $run->excluded_count);
        $this->assertDatabaseCount('saw_results', 2);
        $this->assertDatabaseCount('saw_result_details', 12);

        $x = $this->resultOf($run, 'LAP-X');
        $y = $this->resultOf($run, 'LAP-Y');
        $this->assertEqualsWithDelta(1.0, $x->score, 1e-6);
        $this->assertSame(1, $x->rank);
        $this->assertEqualsWithDelta(0.2575, $y->score, 1e-6);
        $this->assertSame(2, $y->rank);
        $this->assertDatabaseHas('activity_logs', ['action' => 'saw.calculated']);
        $this->assertCount(6, $run->criteria);
    }

    public function test_alternatif_nonaktif_diabaikan_dan_yang_tidak_lengkap_dikecualikan(): void
    {
        $this->signIn();
        $this->setWeights();
        $this->strong();
        $this->weak();
        $this->weak('LAP-OFF', ['is_active' => false]);
        $this->weak('LAP-Z', ['processor' => 'Prosesor Misterius']);

        $this->post(route('admin.saw.run'))->assertSessionHasNoErrors();

        $run = SawRun::firstOrFail();
        $this->assertSame(2, $run->alternatives_count);
        $this->assertSame(1, $run->excluded_count);
        $this->assertSame('LAP-Z', $run->excluded[0]['code']);
        $this->assertSame(['C2'], $run->excluded[0]['missing']);
        $this->assertDatabaseMissing('saw_results', ['alternative_code' => 'LAP-OFF']);
        $this->assertDatabaseMissing('saw_results', ['alternative_code' => 'LAP-Z']);
    }

    public function test_halaman_ranking_menampilkan_hasil_dan_filter_segmen(): void
    {
        $this->signIn();
        $this->setWeights();
        $this->strong();
        $this->weak();
        $this->post(route('admin.saw.run'));

        $this->get(route('admin.ranking.index'))->assertOk()->assertSee('LAP-X')->assertSee('LAP-Y');

        $this->get(route('admin.ranking.index', ['segment' => 'Gamer / High Performance']))
            ->assertOk()->assertSee('LAP-X')->assertDontSee('LAP-Y');
    }

    public function test_hasil_kedaluwarsa_saat_nilai_alternatif_berubah(): void
    {
        $this->signIn();
        $this->setWeights();
        $x = $this->strong();
        $this->weak();
        $this->post(route('admin.saw.run'));
        $run = SawRun::firstOrFail();
        $saw = app(SawService::class);
        $this->assertSame('current', $saw->stateOf($run));

        $x->update(['ram_gb' => 8]);
        app(AlternativeValueService::class)->sync($x);

        $this->assertSame('stale', $saw->stateOf($run));
        $this->get(route('admin.ranking.index'))->assertOk()->assertSee('Kedaluwarsa');
    }

    public function test_hasil_kedaluwarsa_saat_bobot_aktif_berubah(): void
    {
        $this->signIn();
        $this->setWeights();
        $this->strong();
        $this->weak();
        $this->post(route('admin.saw.run'));
        $run = SawRun::firstOrFail();

        $this->setWeights([0.25, 0.25, 0.15, 0.15, 0.1, 0.1]);

        $this->assertSame('stale', app(SawService::class)->stateOf($run));
    }

    public function test_hasil_kedaluwarsa_saat_alternatif_dinonaktifkan(): void
    {
        $this->signIn();
        $this->setWeights();
        $this->strong();
        $y = $this->weak();
        $this->post(route('admin.saw.run'));
        $run = SawRun::firstOrFail();

        $y->update(['is_active' => false]);

        $this->assertSame('stale', app(SawService::class)->stateOf($run));
    }

    public function test_hitung_ulang_membuat_hasil_baru_dan_riwayat_lama_tidak_berubah(): void
    {
        $this->signIn();
        $this->setWeights();
        $this->strong();
        $y = $this->weak();
        $this->post(route('admin.saw.run'));
        $first = SawRun::firstOrFail();

        $y->update(['ram_gb' => 32]);
        app(AlternativeValueService::class)->sync($y);
        $this->post(route('admin.saw.run'));

        $this->assertSame(2, SawRun::count());
        $second = SawRun::latest('id')->firstOrFail();
        $this->assertEqualsWithDelta(0.2575, $this->resultOf($first, 'LAP-Y')->score, 1e-6);
        $this->assertEqualsWithDelta(0.37, $this->resultOf($second, 'LAP-Y')->score, 1e-6);
        $this->assertSame('archive', app(SawService::class)->stateOf($first));
        $this->assertSame('current', app(SawService::class)->stateOf($second));
    }

    public function test_menghapus_alternatif_tidak_merusak_riwayat(): void
    {
        $this->signIn();
        $this->setWeights();
        $x = $this->strong();
        $this->weak();
        $this->post(route('admin.saw.run'));
        $run = SawRun::firstOrFail();

        $x->delete();

        $result = $this->resultOf($run, 'LAP-X');
        $this->assertNull($result->alternative_id);
        $this->assertEqualsWithDelta(1.0, $result->score, 1e-6);
        $this->assertCount(6, $result->details);
    }

    public function test_hasil_valid_terbaru_hanya_diberikan_bila_belum_kedaluwarsa(): void
    {
        $this->signIn();
        $this->setWeights();
        $x = $this->strong();
        $this->weak();
        $saw = app(SawService::class);
        $this->assertNull($saw->latestValidRun());

        $this->post(route('admin.saw.run'));
        $this->assertSame(SawRun::firstOrFail()->id, $saw->latestValidRun()?->id);

        $x->update(['ram_gb' => 8]);
        app(AlternativeValueService::class)->sync($x);
        $this->assertNull($saw->latestValidRun());
    }

    public function test_halaman_detail_menampilkan_snapshot(): void
    {
        $this->signIn();
        $this->setWeights();
        $this->strong();
        $this->weak();
        $this->post(route('admin.saw.run'));

        $this->get(route('admin.saw.show', SawRun::firstOrFail()))
            ->assertOk()
            ->assertSee('LAP-X')
            ->assertSee('C1')
            ->assertSee('Matriks keputusan');
    }
}