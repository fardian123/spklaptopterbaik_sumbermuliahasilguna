<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Criteria\CriterionValueMapper;
use Database\Seeders\CriteriaSeeder;
use Database\Seeders\PriceCategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImportNormalizationTest extends TestCase
{
    use RefreshDatabase;

    private const KATEGORI = 'Mahal (Rp 12 Jt - Rp 18 Jt)';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seed([PriceCategorySeeder::class, CriteriaSeeder::class]);
        $this->actingAs(User::factory()->admin()->create());
    }

    private function headers(): array
    {
        return ['Kode', 'Vendor', 'Nama Produk', 'SKU', 'Prosesor', 'RAM', 'Storage', 'GPU', 'Layar', 'Kategori Harga', 'Segmen Target'];
    }

    private function upload(array $row)
    {
        $handle = fopen('php://memory', 'w+');
        fputcsv($handle, $this->headers(), ';', '"', '\\');
        fputcsv($handle, array_map(fn ($h) => $row[$h], $this->headers()), ';', '"', '\\');
        rewind($handle);
        $content = stream_get_contents($handle);
        fclose($handle);

        return $this->post(route('admin.import.upload'), [
            'file' => UploadedFile::fake()->createWithContent('data.csv', $content),
            'policy' => 'reject',
        ]);
    }

    private function row(string $code, string $category): array
    {
        return [
            'Kode' => $code, 'Vendor' => 'ACER', 'Nama Produk' => 'ACER NB '.$code, 'SKU' => '77-'.$code,
            'Prosesor' => 'Core i5 / R5 / Ultra 5', 'RAM' => '16', 'Storage' => '512', 'GPU' => 'NVIDIA RTX 3050 / 2050',
            'Layar' => '15.6" - 16.0" IPS / FHD', 'Kategori Harga' => $category, 'Segmen Target' => 'Profesional / Content Creator',
        ];
    }

    public function test_kategori_dengan_karakter_mirip_tetap_dikenali(): void
    {
        $variants = [
            "Mahal (Rp\u{00A0}12 Jt - Rp 18 Jt)",      // spasi non-breaking
            "Mahal (Rp 12 Jt \u{2013} Rp 18 Jt)",       // en dash
            "Mahal (Rp 12 Jt \u{2011} Rp 18 Jt)",       // tanda hubung non-breaking
            "Mahal (Rp 12 Jt -\u{200B} Rp 18 Jt)",      // spasi lebar nol
            "Mahal (Rp 12\u{202F}Jt - Rp 18 Jt)",       // spasi sempit non-breaking
            '  mahal (RP 12 JT - rp 18 jt)  ',          // huruf besar/kecil dan spasi tepi
            'Mahal',                                     // nama pendek
        ];

        foreach ($variants as $i => $category) {
            $code = 'V'.$i;

            $this->upload($this->row($code, $category))->assertRedirect(route('admin.import.preview'));
            $this->post(route('admin.import.confirm'))->assertSessionHas('status');

            $this->assertDatabaseHas('alternatives', ['code' => $code, 'price_category' => self::KATEGORI]);
        }
    }

    public function test_kategori_tidak_dikenal_menyebut_pilihan_yang_valid(): void
    {
        $this->upload($this->row('X1', 'Murah Banget'))->assertRedirect(route('admin.import.preview'));

        $this->get(route('admin.import.preview'))->assertOk()
            ->assertSee('Kategori harga tidak dikenal')
            ->assertSee('Pilihan:')
            ->assertSee(self::KATEGORI);
    }

    public function test_normalisasi_menyamakan_kutip_dan_strip_mirip(): void
    {
        $this->assertSame(
            CriterionValueMapper::normalize('14.0" - 16.0" OLED / Touch'),
            CriterionValueMapper::normalize("14.0\u{201D} \u{2013} 16.0\u{2033} OLED\u{00A0}/ Touch")
        );
    }
}