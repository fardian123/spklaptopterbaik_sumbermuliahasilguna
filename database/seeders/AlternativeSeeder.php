<?php

namespace Database\Seeders;

use App\Enums\TargetSegment;
use App\Models\Alternative;
use App\Models\Criterion;
use App\Models\PriceCategoryMap;
use App\Services\Alternatives\SpecParser;
use App\Services\Criteria\AlternativeValueService;
use App\Services\Criteria\CriterionValueMapper;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use RuntimeException;

/**
 * Memuat 100 alternatif dari Excel pengguna.
 *  - Lembar 1: data alternatif (header di baris 4, data mulai baris 5).
 *  - Lembar 2: matriks keputusan pengguna, dipakai HANYA sebagai pembanding hasil pemetaan.
 * Tidak menimpa alternatif yang sudah ada (dilewati berdasarkan kode). Semua-atau-tidak-sama-sekali (transaksi).
 */
class AlternativeSeeder extends Seeder
{
    private const FILE = 'database/seeders/data/100_Data_Laptop_ITG_Skripsi.xlsx';

    /** Baris yang janggal pada Excel. Data TIDAK diubah; hanya ditandai untuk ditinjau admin. */
    private const REVIEW_NOTES = [
        'A79' => 'Kolom RAM 4 GB, tetapi judul produk menyebut 24GB.',
        'A99' => 'Judul ROG Flow Z13 (Ryzen AI Max) tetapi tercatat Core i3/R3, GPU Integrated, kategori Murah, segmen Pelajar/Mahasiswa.',
        'A100' => 'Kolom RAM 4 GB, tetapi judul produk menyebut 64GB; prosesor, kategori, dan segmen juga janggal (lihat A99).',
    ];

    public function run(AlternativeValueService $values): void
    {
        $path = base_path(self::FILE);
        if (! is_file($path)) {
            throw new RuntimeException("Berkas data tidak ditemukan: {$path}\nSalin file Excel Anda ke lokasi tersebut dengan nama 100_Data_Laptop_ITG_Skripsi.xlsx.");
        }

        $reader = IOFactory::createReaderForFile($path);
        $reader->setReadDataOnly(true);
        $book = $reader->load($path);

        $rows = $book->getSheet(0)->toArray(null, true, false, false);
        if (trim((string) ($rows[3][0] ?? '')) !== 'Kode') {
            throw new RuntimeException('Header lembar 1 tidak sesuai: baris ke-4 kolom A harus berisi "Kode".');
        }

        $categories = PriceCategoryMap::all()->keyBy(fn ($map) => CriterionValueMapper::normalize($map->category));
        $criteria = $values->activeCriteria();
        if ($criteria->isEmpty() || $categories->isEmpty()) {
            throw new RuntimeException('Jalankan PriceCategorySeeder dan CriteriaSeeder lebih dulu.');
        }

        $created = 0;
        $skipped = 0;

        DB::transaction(function () use ($rows, $categories, $criteria, $values, &$created, &$skipped) {
            $errors = [];
            $seenSku = [];

            foreach (array_slice($rows, 4) as $index => $row) {
                $line = $index + 5;
                $code = trim((string) ($row[0] ?? ''));
                if ($code === '') {
                    continue;
                }

                if (Alternative::where('code', $code)->exists()) {
                    $skipped++;
                    continue;
                }

                $text = fn (int $i): string => trim((string) ($row[$i] ?? ''));
                $sku = $text(3);
                $ram = SpecParser::toGb($text(5));
                $storage = SpecParser::toGb($text(6));
                $segment = TargetSegment::fromLabel($text(10));
                $category = $categories->get(CriterionValueMapper::normalize($text(9)));

                $problems = [];
                foreach ([1 => 'vendor', 2 => 'nama produk', 3 => 'SKU', 4 => 'prosesor', 7 => 'GPU', 8 => 'layar'] as $i => $label) {
                    if ($text($i) === '') {
                        $problems[] = "{$label} kosong";
                    }
                }
                if ($ram === null) {
                    $problems[] = 'RAM tidak terbaca ('.$text(5).')';
                }
                if ($storage === null) {
                    $problems[] = 'storage tidak terbaca ('.$text(6).')';
                }
                if ($segment === null) {
                    $problems[] = 'segmen tidak dikenal ('.$text(10).')';
                }
                if ($category === null) {
                    $problems[] = 'kategori harga tidak dikenal ('.$text(9).')';
                }
                if ($sku !== '' && isset($seenSku[$sku])) {
                    $problems[] = "SKU ganda dengan {$seenSku[$sku]}";
                }
                if ($problems) {
                    $errors[] = "Baris {$line} ({$code}): ".implode('; ', $problems);
                    continue;
                }
                $seenSku[$sku] = $code;

                $price = isset($row[11]) && is_numeric($row[11]) ? (int) $row[11] : null;

                $alternative = Alternative::create([
                    'code' => $code,
                    'vendor' => $text(1),
                    'product_title' => $text(2),
                    'sku' => $sku,
                    'processor' => $text(4),
                    'ram_gb' => $ram,
                    'storage_gb' => $storage,
                    'gpu' => $text(7),
                    'screen' => $text(8),
                    'price_category' => $category->category,
                    'actual_price' => $price,
                    'target_segment' => $segment,
                    'is_active' => true,
                    'needs_review' => isset(self::REVIEW_NOTES[$code]),
                    'review_note' => self::REVIEW_NOTES[$code] ?? null,
                ]);

                $values->sync($alternative, $criteria);
                $created++;
            }

            if ($errors) {
                throw new RuntimeException("Import dibatalkan, perbaiki data Excel:\n".implode("\n", $errors));
            }
        });

        $this->command?->info("{$created} alternatif dibuat, {$skipped} dilewati (kode sudah ada).");

        $this->crossCheck($book->getSheet(1)->toArray(null, true, false, false));
    }

    /** Bandingkan nilai hasil pemetaan dengan matriks keputusan pada lembar 2 Excel. */
    private function crossCheck(array $matrix): void
    {
        $expected = [];
        foreach (array_slice($matrix, 4) as $row) {
            $code = trim((string) ($row[0] ?? ''));
            if ($code !== '') {
                $expected[$code] = array_slice($row, 2, 6); // C1..C6
            }
        }

        $criterionIds = Criterion::orderBy('sort_order')->pluck('id', 'code');
        $mismatches = [];

        foreach (Alternative::with('criterionValues')->get() as $alternative) {
            if (! isset($expected[$alternative->code])) {
                continue;
            }
            foreach (['C1', 'C2', 'C3', 'C4', 'C5', 'C6'] as $i => $criterionCode) {
                $stored = $alternative->criterionValues->firstWhere('criterion_id', $criterionIds[$criterionCode] ?? null)?->value;
                $excel = (float) ($expected[$alternative->code][$i] ?? 0);

                if ($stored === null || abs($stored - $excel) > 0.001) {
                    $mismatches[] = "{$alternative->code} {$criterionCode}: database=".($stored ?? 'kosong').", Excel={$excel}";
                }
            }
        }

        if ($mismatches === []) {
            $this->command?->info('Pembanding lembar 2: seluruh nilai kriteria cocok dengan Excel.');

            return;
        }

        $this->command?->warn(count($mismatches).' selisih terhadap lembar 2 Excel (maks 20 ditampilkan):');
        foreach (array_slice($mismatches, 0, 20) as $message) {
            $this->command?->line("  - {$message}");
        }
    }
}