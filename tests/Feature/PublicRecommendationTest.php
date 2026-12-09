<?php

namespace Tests\Feature;

use App\Enums\TargetSegment;
use App\Models\Alternative;
use App\Models\Criterion;
use App\Models\User;
use App\Services\Criteria\AlternativeValueService;
use App\Services\Recommendation\RecommendationService;
use App\Services\Saw\SawService;
use App\Services\Weights\WeightService;
use Database\Seeders\CriteriaSeeder;
use Database\Seeders\PriceCategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicRecommendationTest extends TestCase
{
    use RefreshDatabase;

    private const OFFICE = 'Office / Profesional';
    private const GAMER = 'Gamer / High Performance';
    private const SANGAT_MURAH = 'Sangat Murah (< Rp 5 Jt)';
    private const MURAH = 'Murah (Rp 5 Jt - Rp 8 Jt)';
    private const SEDANG = 'Sedang (Rp 8 Jt - Rp 12 Jt)';
    private const MAHAL = 'Mahal (Rp 12 Jt - Rp 18 Jt)';

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([PriceCategorySeeder::class, CriteriaSeeder::class]);
        $ids = Criterion::active()->ordered()->pluck('id')->all();
        app(WeightService::class)->saveManual(array_combine($ids, [0.3, 0.2, 0.15, 0.15, 0.1, 0.1]), null, null);
        $this->user = User::factory()->user()->create();
    }

    private function strong(): array
    {
        return ['processor' => 'Core i7 / R7 / Ultra 7', 'ram_gb' => 32, 'storage_gb' => 1024, 'gpu' => 'NVIDIA RTX 4060 / 5060', 'screen' => '14.0" - 16.0" OLED / Touch'];
    }

    private function weak(): array
    {
        return ['processor' => 'Intel N-Series / Celeron', 'ram_gb' => 4, 'storage_gb' => 256, 'gpu' => 'Integrated Intel / AMD', 'screen' => '14.0" HD / FHD'];
    }

    private function makeAlt(string $code, array $override = []): Alternative
    {
        $alternative = Alternative::factory()->create(array_merge([
            'code' => $code,
            'sku' => 'sku-' . $code,
            'vendor' => 'ACER',
            'product_title' => 'Produk ' . $code,
            'processor' => 'Core i5 / R5 / Ultra 5',
            'ram_gb' => 16,
            'storage_gb' => 512,
            'gpu' => 'Integrated Intel / AMD',
            'screen' => '15.6" - 16.0" IPS / FHD',
            'price_category' => self::MURAH,
            'target_segment' => self::OFFICE,
            'stock' => 5,
            'is_active' => true,
            'needs_review' => false,
            'review_note' => null,
            'actual_price' => null,
        ], $override));
        app(AlternativeValueService::class)->sync($alternative);

        return $alternative;
    }

    private function hitungSaw(): void
    {
        app(SawService::class)->calculate(null);
    }

    private function search(array $params)
    {
        return $this->actingAs($this->user)->get(route('recommendation.index', $params));
    }

    public function test_tamu_tidak_dapat_mengakses_pencarian_atau_hasil_rekomendasi(): void
    {
        $this->get(route('home'))->assertRedirect(route('login'));
        $this->get(route('recommendation.index', ['keperluan' => self::OFFICE]))->assertRedirect(route('login'));
    }

    public function test_halaman_pencarian_tampil_untuk_user_login_tanpa_istilah_metode(): void
    {
        $response = $this->actingAs($this->user)->get(route('home'))->assertOk()
            ->assertSee('Harga minimum')->assertSee('Harga maksimum')->assertSee('Cari rekomendasi');

        foreach (TargetSegment::cases() as $case) {
            $response->assertSee($case->label());
        }

        $this->assertDoesNotMatchRegularExpression('/\b(ahp|saw|bobot|skor|peringkat|ranking|sku)\b/i', $response->getContent());
    }

    public function test_validasi_menolak_input_tidak_valid(): void
    {
        $cases = [
            [['keperluan' => self::OFFICE, 'min' => '9.000.000', 'max' => '5.000.000'], 'max'],
            [['keperluan' => 'Gaming'], 'keperluan'],
            [[], 'keperluan'],
            [['keperluan' => [self::OFFICE]], 'keperluan'],
            [['keperluan' => self::OFFICE, 'min' => 'abc'], 'min'],
            [['keperluan' => self::OFFICE, 'min' => '-5'], 'min'],
            [['keperluan' => self::OFFICE, 'max' => '5.00'], 'max'],
            [['keperluan' => self::OFFICE, 'max' => '99999999999999'], 'max'],
        ];

        foreach ($cases as [$params, $field]) {
            $this->search($params)->assertRedirect()->assertSessionHasErrors($field);
        }
    }

    public function test_input_dipertahankan_saat_validasi_gagal(): void
    {
        $this->actingAs($this->user)->followingRedirects()
            ->get(route('recommendation.index', ['keperluan' => self::OFFICE, 'min' => '9.000.000', 'max' => '5.000.000']))
            ->assertOk()
            ->assertSee('value="9.000.000"', false)
            ->assertSee('value="5.000.000"', false)
            ->assertSee('Harga maksimum tidak boleh lebih kecil dari harga minimum.');
    }

    public function test_belum_ada_hasil_perhitungan_menampilkan_sedang_diperbarui(): void
    {
        $this->makeAlt('OFF-1');

        $this->search(['keperluan' => self::OFFICE])->assertOk()
            ->assertSee('Rekomendasi sedang diperbarui')->assertDontSee('Produk OFF-1');
    }

    public function test_hasil_kedaluwarsa_menampilkan_sedang_diperbarui(): void
    {
        $alternative = $this->makeAlt('OFF-1');
        $this->hitungSaw();
        $this->search(['keperluan' => self::OFFICE])->assertOk()->assertSee('Produk OFF-1');

        $alternative->update(['is_active' => false]);

        $this->search(['keperluan' => self::OFFICE])->assertOk()
            ->assertSee('Rekomendasi sedang diperbarui')->assertDontSee('Produk OFF-1');
    }

    public function test_segmen_difilter_ketat(): void
    {
        $this->makeAlt('OFF-1', ['target_segment' => self::OFFICE]);
        $this->makeAlt('GAM-1', ['target_segment' => self::GAMER]);
        $this->makeAlt('PEL-1', ['target_segment' => 'Pelajar Entry']);
        $this->hitungSaw();

        $this->search(['keperluan' => self::OFFICE])->assertOk()
            ->assertSee('Produk OFF-1')->assertDontSee('Produk GAM-1')->assertDontSee('Produk PEL-1');
    }

    public function test_filter_harga_memakai_irisan_rentang(): void
    {
        $this->makeAlt('SM', ['price_category' => self::SANGAT_MURAH]);
        $this->makeAlt('MU', ['price_category' => self::MURAH]);
        $this->makeAlt('SE', ['price_category' => self::SEDANG]);
        $this->hitungSaw();

        // Rentang di dalam satu kategori.
        $this->search(['keperluan' => self::OFFICE, 'min' => '6.000.000', 'max' => '7.000.000'])
            ->assertSee('Produk MU')->assertDontSee('Produk SM')->assertDontSee('Produk SE');

        // Batas bawah tepat di batas kategori: kategori di bawahnya (batas atas eksklusif) tidak ikut.
        $this->search(['keperluan' => self::OFFICE, 'min' => '8.000.000'])
            ->assertSee('Produk SE')->assertDontSee('Produk MU')->assertDontSee('Produk SM');

        // Rentang sempit tepat di Rp 5 juta: hanya kategori yang dimulai di sana.
        $this->search(['keperluan' => self::OFFICE, 'min' => '5000000', 'max' => 'Rp 5.000.000'])
            ->assertSee('Produk MU')->assertDontSee('Produk SM');

        // Hanya batas atas.
        $this->search(['keperluan' => self::OFFICE, 'max' => '5.000.000'])
            ->assertSee('Produk SM')->assertSee('Produk MU')->assertDontSee('Produk SE');
    }

    public function test_label_utama_dan_alternatif(): void
    {
        $this->makeAlt('TOP', $this->strong());
        $this->makeAlt('LOW', $this->weak());
        $this->hitungSaw();

        $this->search(['keperluan' => self::OFFICE])->assertOk()
            ->assertSeeInOrder(['Rekomendasi Utama', 'Produk TOP', 'Alternatif Sesuai Kebutuhan', 'Produk LOW']);
    }

    public function test_hasil_rekomendasi_menampilkan_informasi_stok_laptop(): void
    {
        $this->makeAlt('ADA', ['stock' => 7] + $this->strong());
        $this->makeAlt('HABIS', ['stock' => 0] + $this->weak());
        $this->hitungSaw();

        $this->search(['keperluan' => self::OFFICE])->assertOk()
            ->assertSee('Stok: 7 unit')
            ->assertSee('Stok habis')
            ->assertSee('Habis (0 unit)');
    }

    public function test_tidak_ada_bocoran_di_html(): void
    {
        $this->makeAlt('LEAK', ['sku' => '99-SECRET', 'needs_review' => true, 'review_note' => 'CATATAN-RAHASIA', 'actual_price' => 7777777] + $this->strong());
        $this->hitungSaw();

        $response = $this->search(['keperluan' => self::OFFICE])->assertOk()->assertSee('Produk LEAK');
        $html = $response->getContent();

        foreach (['99-secret', 'catatan-rahasia', '7777777', '7.777.777', 'needs_review'] as $needle) {
            $this->assertStringNotContainsStringIgnoringCase($needle, $html);
        }
        $this->assertDoesNotMatchRegularExpression('/\b(ahp|saw|bobot|skor|peringkat|ranking|sku)\b/i', $html);
    }

    public function test_resource_hanya_memuat_kunci_daftar_putih(): void
    {
        $this->makeAlt('OFF-1', ['stock' => 12]);
        $this->hitungSaw();

        $result = app(RecommendationService::class)->search(null, null, TargetSegment::Office);

        $this->assertTrue($result['available']);
        $this->assertSame(12, $result['items'][0]['stok']);
        $keys = array_keys($result['items'][0]);
        sort($keys);
        $expected = ['nama', 'vendor', 'prosesor', 'ram', 'penyimpanan', 'gpu', 'layar', 'stok', 'kategori_harga', 'rentang_harga', 'segmen', 'label', 'utama', 'alasan'];
        sort($expected);
        $this->assertSame($expected, $keys);
        $this->assertStringNotContainsString('sku-OFF-1', json_encode($result));
    }

    public function test_hasil_kosong_berbasis_data_tanpa_memperluas_filter(): void
    {
        $this->makeAlt('OFF-1', ['price_category' => self::MURAH]);
        $this->makeAlt('GAM-1', ['target_segment' => self::GAMER, 'price_category' => self::MAHAL]);
        $this->hitungSaw();

        $this->search(['keperluan' => self::OFFICE, 'min' => '20.000.000'])->assertOk()
            ->assertSee('Belum ada laptop yang cocok')
            ->assertSee('Ubah filter')
            ->assertSee('value="20.000.000"', false)
            ->assertSee('Murah')
            ->assertSee('Rp 5 jt')
            ->assertDontSee('Produk OFF-1')
            ->assertDontSee('Produk GAM-1')
            ->assertDontSee('Rp 12 jt');
    }

    public function test_hasil_kosong_untuk_segmen_tanpa_data(): void
    {
        $this->makeAlt('OFF-1');
        $this->hitungSaw();

        $this->search(['keperluan' => 'Pelajar / Mahasiswa'])->assertOk()
            ->assertSee('Belum ada laptop untuk keperluan ini')->assertDontSee('Produk OFF-1');
    }

    public function test_alternatif_perlu_ditinjau_dapat_disembunyikan_lewat_konfigurasi(): void
    {
        $this->makeAlt('REV-1', ['needs_review' => true]);
        $this->hitungSaw();

        $this->search(['keperluan' => self::OFFICE])->assertSee('Produk REV-1');

        config(['retrotech.public.hide_needs_review' => true]);

        $this->search(['keperluan' => self::OFFICE])->assertDontSee('Produk REV-1');
    }

    public function test_jumlah_hasil_dibatasi(): void
    {
        config(['retrotech.public.max_results' => 2]);
        $this->makeAlt('A-1', $this->strong());
        $this->makeAlt('A-2', ['ram_gb' => 16]);
        $this->makeAlt('A-3', $this->weak());
        $this->hitungSaw();

        $this->search(['keperluan' => self::OFFICE])->assertOk()
            ->assertSee('Menampilkan 2 dari 3 laptop yang sesuai.')
            ->assertDontSee('Produk A-3');
    }

    public function test_alasan_berasal_dari_data_tersimpan(): void
    {
        $this->makeAlt('TOP', $this->strong());
        $this->hitungSaw();

        $this->search(['keperluan' => self::OFFICE])->assertOk()->assertSee('Unggul pada');
    }

    public function test_format_rupiah_yang_beragam_diterima(): void
    {
        $this->makeAlt('OFF-1');
        $this->hitungSaw();

        $this->search(['keperluan' => self::OFFICE, 'min' => 'Rp 5.000.000', 'max' => '8000000'])
            ->assertOk()->assertSee('Produk OFF-1');
    }
}
