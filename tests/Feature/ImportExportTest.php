<?php

namespace Tests\Feature;

use App\Models\Alternative;
use App\Models\Criterion;
use App\Models\User;
use App\Services\Criteria\AlternativeValueService;
use App\Services\Saw\SawService;
use App\Services\Weights\WeightService;
use Database\Seeders\CriteriaSeeder;
use Database\Seeders\PriceCategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class ImportExportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seed([PriceCategorySeeder::class, CriteriaSeeder::class]);
        $this->actingAs(User::factory()->admin()->create());
    }

    private function headers(): array
    {
        return ['Kode', 'Vendor', 'Nama Produk', 'SKU', 'Prosesor', 'RAM', 'Storage', 'GPU', 'Layar', 'Kategori Harga', 'Segmen Target', 'Harga Aktual', 'Stok', 'Aktif', 'Perlu Ditinjau', 'Catatan Tinjauan'];
    }

    private function row(array $override = []): array
    {
        return array_merge([
            'Kode' => 'IMP-1',
            'Vendor' => 'ACER',
            'Nama Produk' => 'ACER NB TEST',
            'SKU' => '11-000001',
            'Prosesor' => 'Core i7 / R7 / Ultra 7',
            'RAM' => '32 GB',
            'Storage' => '1 TB',
            'GPU' => 'NVIDIA RTX 4060 / 5060',
            'Layar' => '14.0" - 16.0" OLED / Touch',
            'Kategori Harga' => 'Sangat Mahal (> Rp 18 Jt)',
            'Segmen Target' => 'Gamer / High Performance',
            'Harga Aktual' => '',
            'Stok' => '',
            'Aktif' => '',
            'Perlu Ditinjau' => '',
            'Catatan Tinjauan' => '',
        ], $override);
    }

    private function csv(array $rows, ?array $headers = null): string
    {
        $headers ??= $this->headers();
        $h = fopen('php://memory', 'w+');
        fputcsv($h, $headers, ';', '"', '\\');
        foreach ($rows as $row) {
            fputcsv($h, array_map(fn($k) => $row[$k] ?? '', $headers), ';', '"', '\\');
        }
        rewind($h);
        $content = stream_get_contents($h);
        fclose($h);

        return $content;
    }

    private function upload(string $content, string $policy = 'reject')
    {
        return $this->post(route('admin.import.upload'), [
            'file' => UploadedFile::fake()->createWithContent('data.csv', $content),
            'policy' => $policy,
        ]);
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
            'price_category' => 'Murah (Rp 5 Jt - Rp 8 Jt)',
            'target_segment' => 'Office / Profesional',
            'is_active' => true,
            'needs_review' => false,
            'review_note' => null,
            'actual_price' => null,
        ], $override));
        app(AlternativeValueService::class)->sync($alternative);

        return $alternative;
    }

    private function valueOf(Alternative $alternative, string $code): ?float
    {
        return $alternative->criterionValues()->whereHas('criterion', fn($q) => $q->where('code', $code))->first()?->value;
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        auth()->logout();

        $this->get(route('admin.import.index'))->assertRedirect(route('login'));
        $this->post(route('admin.import.upload'), [])->assertRedirect(route('login'));
        $this->get(route('admin.import.template', 'csv'))->assertRedirect(route('login'));
        $this->get(route('admin.export.alternatives', 'csv'))->assertRedirect(route('login'));
        $this->get(route('admin.export.ranking', 'csv'))->assertRedirect(route('login'));
    }

    public function test_halaman_import_tampil(): void
    {
        $this->get(route('admin.import.index'))->assertOk()->assertSee('Import alternatif')->assertSee('Tolak');
    }

    public function test_template_csv_berisi_header_lengkap(): void
    {
        $response = $this->get(route('admin.import.template', 'csv'))->assertOk();

        $this->assertStringContainsString('Kode;Vendor;"Nama Produk";SKU;Prosesor;"RAM (GB)";"Storage (GB)"', $response->streamedContent());
    }

    public function test_template_xlsx_dapat_diunduh(): void
    {
        $response = $this->get(route('admin.import.template', 'xlsx'))->assertOk();

        $this->assertSame('PK', substr($response->streamedContent(), 0, 2));
    }

    public function test_import_valid_disimpan_dengan_nilai_kriteria(): void
    {
        $this->upload($this->csv([
            $this->row(),
            $this->row([
                'Kode' => 'IMP-2',
                'SKU' => '11-000002',
                'Prosesor' => 'Intel N-Series / Celeron',
                'RAM' => '4',
                'Storage' => '256',
                'GPU' => 'Integrated Intel / AMD',
                'Layar' => '14.0" HD / FHD',
                'Kategori Harga' => 'Sangat Murah (< Rp 5 Jt)',
                'Segmen Target' => 'Pelajar Entry',
            ]),
        ]))->assertRedirect(route('admin.import.preview'));

        $this->get(route('admin.import.preview'))->assertOk()->assertSee('IMP-1')->assertSee('IMP-2');

        $this->post(route('admin.import.confirm'))->assertRedirect(route('admin.import.index'))->assertSessionHas('status');

        $this->assertDatabaseCount('alternatives', 2);
        $first = Alternative::where('code', 'IMP-1')->firstOrFail();
        $this->assertSame(32, $first->ram_gb);
        $this->assertSame(1024, $first->storage_gb);
        $this->assertTrue($first->is_active);
        $this->assertFalse($first->needs_review);
        $this->assertDatabaseCount('alternative_criteria_values', 12);
        $this->assertEquals(4, $this->valueOf($first, 'C3'));
        $this->assertDatabaseHas('activity_logs', ['action' => 'import.committed']);
    }

    public function test_header_wajib_yang_hilang_ditolak(): void
    {
        $headers = array_values(array_diff($this->headers(), ['SKU']));

        $this->upload($this->csv([$this->row()], $headers))->assertSessionHasErrors('file');

        $this->assertDatabaseCount('alternatives', 0);
    }

    public function test_segmen_tidak_dikenal_menjadi_error_dan_tidak_disimpan(): void
    {
        $this->upload($this->csv([$this->row(['Segmen Target' => 'Gaming'])]))->assertRedirect(route('admin.import.preview'));

        $this->get(route('admin.import.preview'))->assertOk()->assertSee('Segmen target tidak dikenal');
        $this->post(route('admin.import.confirm'))->assertRedirect(route('admin.import.preview'))->assertSessionHas('error');

        $this->assertDatabaseCount('alternatives', 0);
    }

    public function test_kategori_harga_tidak_dikenal_menjadi_error(): void
    {
        $this->upload($this->csv([$this->row(['Kategori Harga' => 'Murah Banget'])]));

        $this->get(route('admin.import.preview'))->assertOk()->assertSee('Kategori harga tidak dikenal');
        $this->post(route('admin.import.confirm'))->assertSessionHas('error');

        $this->assertDatabaseCount('alternatives', 0);
    }

    public function test_kode_ganda_di_dalam_berkas_menjadi_error(): void
    {
        $this->upload($this->csv([$this->row(), $this->row(['SKU' => '11-000002'])]));

        $this->get(route('admin.import.preview'))->assertOk()->assertSee('Kode ganda');
        $this->post(route('admin.import.confirm'))->assertSessionHas('error');

        $this->assertDatabaseCount('alternatives', 0);
    }

    public function test_sku_milik_alternatif_lain_menjadi_error(): void
    {
        $this->makeAlt('OLD-1', ['sku' => '11-000001']);

        $this->upload($this->csv([$this->row()]), 'update');

        $this->get(route('admin.import.preview'))->assertOk()->assertSee('SKU sudah dipakai');
        $this->post(route('admin.import.confirm'))->assertSessionHas('error');

        $this->assertDatabaseCount('alternatives', 1);
    }

    public function test_kebijakan_tolak_membatalkan_bila_kode_sudah_ada(): void
    {
        $this->makeAlt('IMP-1', ['product_title' => 'LAMA']);

        $this->upload($this->csv([$this->row(), $this->row(['Kode' => 'IMP-2', 'SKU' => '11-000002'])]), 'reject');

        $this->get(route('admin.import.preview'))->assertOk()->assertSee('Kode sudah ada di database');
        $this->post(route('admin.import.confirm'))->assertSessionHas('error');

        $this->assertDatabaseCount('alternatives', 1);
        $this->assertSame('LAMA', Alternative::where('code', 'IMP-1')->firstOrFail()->product_title);
    }

    public function test_kebijakan_lewati_menambah_yang_baru_dan_tidak_mengubah_yang_lama(): void
    {
        $this->makeAlt('IMP-1', ['product_title' => 'LAMA']);

        $this->upload($this->csv([$this->row(['Nama Produk' => 'BARU']), $this->row(['Kode' => 'IMP-2', 'SKU' => '11-000002'])]), 'skip');
        $this->post(route('admin.import.confirm'))->assertSessionHas('status');

        $this->assertDatabaseCount('alternatives', 2);
        $this->assertSame('LAMA', Alternative::where('code', 'IMP-1')->firstOrFail()->product_title);
        $this->assertDatabaseHas('alternatives', ['code' => 'IMP-2']);
    }

    public function test_kebijakan_perbarui_mengubah_data_dan_menghitung_ulang_nilai(): void
    {
        $existing = $this->makeAlt('IMP-1', ['sku' => '11-000001', 'ram_gb' => 8]);
        $this->assertEquals(2, $this->valueOf($existing, 'C3'));

        $this->upload($this->csv([$this->row()]), 'update');
        $this->post(route('admin.import.confirm'))->assertSessionHas('status');

        $this->assertDatabaseCount('alternatives', 1);
        $existing->refresh();
        $this->assertSame(32, $existing->ram_gb);
        $this->assertSame('ACER NB TEST', $existing->product_title);
        $this->assertEquals(4, $this->valueOf($existing, 'C3'));
    }

    public function test_data_janggal_diimpor_apa_adanya_dengan_tanda_tinjau(): void
    {
        $this->upload($this->csv([$this->row(['Perlu Ditinjau' => 'ya', 'Catatan Tinjauan' => 'RAM tidak cocok dengan judul'])]));
        $this->post(route('admin.import.confirm'))->assertSessionHas('status');

        $this->assertDatabaseHas('alternatives', [
            'code' => 'IMP-1',
            'needs_review' => true,
            'review_note' => 'RAM tidak cocok dengan judul',
        ]);
    }

    public function test_format_angka_dan_status_yang_beragam_dibaca_benar(): void
    {
        $this->upload($this->csv([$this->row(['RAM' => '16 GB', 'Storage' => '512', 'Harga Aktual' => '12.500.000', 'Stok' => '9', 'Aktif' => 'tidak'])]));
        $this->post(route('admin.import.confirm'))->assertSessionHas('status');

        $alternative = Alternative::where('code', 'IMP-1')->firstOrFail();
        $this->assertSame(16, $alternative->ram_gb);
        $this->assertSame(512, $alternative->storage_gb);
        $this->assertSame(12500000, (int) $alternative->actual_price);
        $this->assertSame(9, $alternative->stock);
        $this->assertFalse($alternative->is_active);
    }

    public function test_berkas_xlsx_dapat_diimpor(): void
    {
        $book = new Spreadsheet();
        $sheet = $book->getActiveSheet();
        $sheet->fromArray([$this->headers()], null, 'A1');
        $row = $this->row();
        $sheet->fromArray([array_map(fn($k) => $row[$k], $this->headers())], null, 'A2');
        $path = sys_get_temp_dir() . '/imp_' . uniqid() . '.xlsx';
        (new Xlsx($book))->save($path);

        $file = new UploadedFile($path, 'data.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
        $this->post(route('admin.import.upload'), ['file' => $file, 'policy' => 'reject'])
            ->assertRedirect(route('admin.import.preview'));
        $this->post(route('admin.import.confirm'))->assertSessionHas('status');
        @unlink($path);

        $this->assertDatabaseHas('alternatives', ['code' => 'IMP-1', 'sku' => '11-000001']);
    }

    public function test_ekspor_alternatif_csv_menetralkan_formula(): void
    {
        $this->makeAlt('EXP-1', ['product_title' => '=HYPERLINK("x")']);

        $response = $this->get(route('admin.export.alternatives', 'csv'))->assertOk();
        $content = $response->streamedContent();

        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('Kode;Vendor;"Nama Produk";SKU', $content);
        $this->assertStringContainsString('EXP-1', $content);
        $this->assertStringContainsString('sku-EXP-1', $content);
        $this->assertStringContainsString("'=HYPERLINK", $content);
        $this->assertDatabaseHas('activity_logs', ['action' => 'export.downloaded']);
    }

    public function test_ekspor_alternatif_xlsx_dapat_diunduh(): void
    {
        $this->makeAlt('EXP-1');

        $response = $this->get(route('admin.export.alternatives', 'xlsx'))->assertOk();

        $this->assertSame('PK', substr($response->streamedContent(), 0, 2));
    }

    public function test_ekspor_ranking_tanpa_hasil_diarahkan_dengan_pesan(): void
    {
        $this->get(route('admin.export.ranking', 'csv'))
            ->assertRedirect(route('admin.import.index'))
            ->assertSessionHas('error');
    }

    public function test_ekspor_ranking_memuat_hasil_dan_status(): void
    {
        $ids = Criterion::active()->ordered()->pluck('id')->all();
        app(WeightService::class)->saveManual(array_combine($ids, [0.3, 0.2, 0.15, 0.15, 0.1, 0.1]), null, null);
        $this->makeAlt('LAP-X', [
            'price_category' => 'Murah (Rp 5 Jt - Rp 8 Jt)',
            'processor' => 'Core i7 / R7 / Ultra 7',
            'ram_gb' => 32,
            'storage_gb' => 1024,
            'gpu' => 'NVIDIA RTX 4060 / 5060',
            'screen' => '14.0" - 16.0" OLED / Touch',
        ]);
        $this->makeAlt('LAP-Y', [
            'price_category' => 'Sangat Mahal (> Rp 18 Jt)',
            'processor' => 'Intel N-Series / Celeron',
            'ram_gb' => 4,
            'storage_gb' => 256,
            'gpu' => 'Integrated Intel / AMD',
            'screen' => '14.0" HD / FHD',
        ]);
        app(SawService::class)->calculate(null);

        $content = $this->get(route('admin.export.ranking', 'csv'))->assertOk()->streamedContent();

        $this->assertStringContainsString('"Rank Global";"Rank Segmen";Kode', $content);
        $this->assertStringContainsString('LAP-X', $content);
        $this->assertStringContainsString('LAP-Y', $content);
        $this->assertStringContainsString('Terbaru', $content);
    }

    public function test_pembatalan_menghapus_berkas_yang_menunggu(): void
    {
        $this->upload($this->csv([$this->row()]))->assertRedirect(route('admin.import.preview'));

        $this->post(route('admin.import.cancel'))->assertRedirect(route('admin.import.index'));

        $this->get(route('admin.import.preview'))->assertRedirect(route('admin.import.index'));
        $this->assertDatabaseCount('alternatives', 0);
    }

    public function test_hasil_ekspor_dapat_diimpor_kembali_tanpa_error(): void
    {
        $this->makeAlt('RT-1', ['stock' => 4]);
        $this->makeAlt('RT-2', ['target_segment' => 'Gamer / High Performance', 'actual_price' => 7500000, 'stock' => 11]);

        $exported = $this->get(route('admin.export.alternatives', 'csv'))->assertOk()->streamedContent();

        $this->upload($exported, 'update')->assertRedirect(route('admin.import.preview'));
        $this->post(route('admin.import.confirm'))->assertSessionHas('status');

        $this->assertDatabaseCount('alternatives', 2);
        $this->assertSame(7500000, (int) Alternative::where('code', 'RT-2')->firstOrFail()->actual_price);
        $this->assertSame(4, Alternative::where('code', 'RT-1')->firstOrFail()->stock);
        $this->assertSame(11, Alternative::where('code', 'RT-2')->firstOrFail()->stock);
    }
}