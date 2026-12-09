<?php

namespace Database\Seeders;

use App\Enums\TargetSegment;
use App\Models\Alternative;
use App\Models\Criterion;
use App\Models\PriceCategoryMap;
use App\Services\Alternatives\SpecParser;
use App\Services\Criteria\AlternativeValueService;
use App\Services\Criteria\CriterionValueMapper;
use App\Services\Import\AlternativeColumns;
use App\Services\Import\SpreadsheetReader;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use RuntimeException;

/**
 * Memuat alternatif dari Excel (.xlsx) atau CSV pengguna.
 *  - Lembar 1 Excel: data alternatif (header di baris 4, data mulai baris 5).
 *  - Lembar 2 Excel: matriks keputusan pengguna, dipakai HANYA sebagai pembanding hasil pemetaan.
 * Mendukung kolom opsional `Stok` / `Stock` dan `Harga Aktual` berdasarkan nama header (baik dari XLSX maupun CSV).
 * Tidak menimpa alternatif yang sudah ada (dilewati berdasarkan kode). Semua-atau-tidak-sama-sekali (transaksi).
 */
class AlternativeSeeder extends Seeder
{
    private const XLSX_FILE = 'database/seeders/data/100_Data_Laptop_ITG_Skripsi.xlsx';
    private const CSV_FILE = 'database/seeders/data/100_Data_Laptop_ITG_Skripsi.csv';

    /** Baris yang janggal pada Excel. Data TIDAK diubah; hanya ditandai untuk ditinjau admin. */
    private const REVIEW_NOTES = [
        'A79' => 'Kolom RAM 4 GB, tetapi judul produk menyebut 24GB.',
        'A99' => 'Judul ROG Flow Z13 (Ryzen AI Max) tetapi tercatat Core i3/R3, GPU Integrated, kategori Murah, segmen Pelajar/Mahasiswa.',
        'A100' => 'Kolom RAM 4 GB, tetapi judul produk menyebut 64GB; prosesor, kategori, dan segmen juga janggal (lihat A99).',
    ];

    public function run(AlternativeValueService $values, SpreadsheetReader $csvReader): void
    {
        $xlsxPath = base_path(self::XLSX_FILE);
        $csvPath = base_path(self::CSV_FILE);

        if (! is_file($xlsxPath) && ! is_file($csvPath)) {
            throw new RuntimeException("Berkas data tidak ditemukan di {$xlsxPath} atau {$csvPath}.");
        }

        $categories = PriceCategoryMap::all()->keyBy(fn ($map) => CriterionValueMapper::normalize($map->category));
        $criteria = $values->activeCriteria();
        if ($criteria->isEmpty() || $categories->isEmpty()) {
            throw new RuntimeException('Jalankan PriceCategorySeeder dan CriteriaSeeder lebih dulu.');
        }

        $book = null;
        if (is_file($xlsxPath)) {
            $reader = IOFactory::createReaderForFile($xlsxPath);
            $reader->setReadDataOnly(true);
            $book = $reader->load($xlsxPath);
            $rawRows = $book->getSheet(0)->toArray(null, true, false, false);
            $records = $this->recordsFromRawSheet($rawRows);
            $csvStockMap = $this->csvStockMapIfNeeded($rawRows[3] ?? [], $csvPath, $csvReader);
        } else {
            $records = $this->recordsFromCsv($csvPath, $csvReader);
            $csvStockMap = [];
        }

        $created = 0;
        $skipped = 0;

        DB::transaction(function () use ($records, $csvStockMap, $categories, $criteria, $values, &$created, &$skipped) {
            $errors = [];
            $seenSku = [];

            foreach ($records as $record) {
                $line = $record['line'];
                $row = $record['data'];
                $code = trim((string) ($row['code'] ?? ''));
                if ($code === '') {
                    continue;
                }

                if (Alternative::where('code', $code)->exists()) {
                    $skipped++;
                    continue;
                }

                $text = fn (string $field): string => trim((string) ($row[$field] ?? ''));
                $sku = $text('sku');
                $ram = SpecParser::toGb($text('ram_gb'));
                $storage = SpecParser::toGb($text('storage_gb'));
                $segment = TargetSegment::fromLabel($text('target_segment'));
                $category = $categories->get(CriterionValueMapper::normalize($text('price_category')));

                $rawStock = $row['stock'] ?? ($csvStockMap[mb_strtolower($code)] ?? null);
                $stock = $this->parseStock($rawStock);

                $problems = [];
                foreach ([
                    'vendor' => 'vendor',
                    'product_title' => 'nama produk',
                    'sku' => 'SKU',
                    'processor' => 'prosesor',
                    'gpu' => 'GPU',
                    'screen' => 'layar',
                ] as $field => $label) {
                    if ($text($field) === '') {
                        $problems[] = "{$label} kosong";
                    }
                }
                if ($ram === null) {
                    $problems[] = 'RAM tidak terbaca ('.$text('ram_gb').')';
                }
                if ($storage === null) {
                    $problems[] = 'storage tidak terbaca ('.$text('storage_gb').')';
                }
                if ($segment === null) {
                    $problems[] = 'segmen tidak dikenal ('.$text('target_segment').')';
                }
                if ($category === null) {
                    $problems[] = 'kategori harga tidak dikenal ('.$text('price_category').')';
                }
                if ($stock === false) {
                    $problems[] = 'stok tidak valid ('.trim((string) $rawStock).')';
                }
                if ($sku !== '' && isset($seenSku[$sku])) {
                    $problems[] = "SKU ganda dengan {$seenSku[$sku]}";
                }
                if ($problems) {
                    $errors[] = "Baris {$line} ({$code}): ".implode('; ', $problems);
                    continue;
                }
                $seenSku[$sku] = $code;

                $rawPrice = $row['actual_price'] ?? null;
                $price = ($rawPrice !== null && $rawPrice !== '' && is_numeric($rawPrice)) ? (int) $rawPrice : null;

                $alternative = Alternative::create([
                    'code' => $code,
                    'vendor' => $text('vendor'),
                    'product_title' => $text('product_title'),
                    'sku' => $sku,
                    'processor' => $text('processor'),
                    'ram_gb' => $ram,
                    'storage_gb' => $storage,
                    'gpu' => $text('gpu'),
                    'screen' => $text('screen'),
                    'price_category' => $category->category,
                    'actual_price' => $price,
                    'stock' => $stock,
                    'target_segment' => $segment,
                    'is_active' => true,
                    'needs_review' => isset(self::REVIEW_NOTES[$code]),
                    'review_note' => self::REVIEW_NOTES[$code] ?? null,
                ]);

                $values->sync($alternative, $criteria);
                $created++;
            }

            if ($errors) {
                throw new RuntimeException("Import dibatalkan, perbaiki data seeder:\n".implode("\n", $errors));
            }
        });

        $this->command?->info("{$created} alternatif dibuat, {$skipped} dilewati (kode sudah ada).");

        if ($book && $book->getSheetCount() > 1) {
            $this->crossCheck($book->getSheet(1)->toArray(null, true, false, false));
        }
    }

    /**
     * @param  list<list<mixed>>  $rows
     * @return list<array{line:int,data:array<string,mixed>}>
     */
    private function recordsFromRawSheet(array $rows): array
    {
        $headerRow = $rows[3] ?? [];
        if (trim((string) ($headerRow[0] ?? '')) !== 'Kode') {
            throw new RuntimeException('Header lembar 1 tidak sesuai: baris ke-4 kolom A harus berisi "Kode".');
        }

        $map = AlternativeColumns::mapHeader(array_map(fn ($v) => $v === null ? null : (string) $v, $headerRow));
        $fallback = [
            'code' => 0,
            'vendor' => 1,
            'product_title' => 2,
            'sku' => 3,
            'processor' => 4,
            'ram_gb' => 5,
            'storage_gb' => 6,
            'gpu' => 7,
            'screen' => 8,
            'price_category' => 9,
            'target_segment' => 10,
            'actual_price' => 11,
        ];

        $columns = array_merge($fallback, $map);
        // Bila kolom ke-11 dipakai untuk Stok di Excel pengguna tanpa Harga Aktual, jangan anggap kolom itu actual_price.
        if (isset($map['stock']) && ! isset($map['actual_price']) && $map['stock'] === 11) {
            unset($columns['actual_price']);
        }

        $records = [];
        foreach (array_slice($rows, 4) as $index => $row) {
            $data = [];
            foreach ($columns as $field => $colIndex) {
                $data[$field] = $row[$colIndex] ?? null;
            }
            $records[] = ['line' => $index + 5, 'data' => $data];
        }

        return $records;
    }

    /** @return list<array{line:int,data:array<string,mixed>}> */
    private function recordsFromCsv(string $csvPath, SpreadsheetReader $reader): array
    {
        return $reader->records($csvPath, 'csv');
    }

    /**
     * Jika Excel belum memiliki kolom Stok, coba baca nilai stok per kode dari CSV bila tersedia.
     *
     * @param  list<mixed>  $xlsxHeader
     * @return array<string, mixed>
     */
    private function csvStockMapIfNeeded(array $xlsxHeader, string $csvPath, SpreadsheetReader $reader): array
    {
        $xlsxMap = AlternativeColumns::mapHeader(array_map(fn ($v) => $v === null ? null : (string) $v, $xlsxHeader));
        if (isset($xlsxMap['stock']) || ! is_file($csvPath)) {
            return [];
        }

        $stockMap = [];
        foreach ($reader->records($csvPath, 'csv') as $record) {
            $code = trim((string) ($record['data']['code'] ?? ''));
            if ($code !== '' && array_key_exists('stock', $record['data'])) {
                $stockMap[mb_strtolower($code)] = $record['data']['stock'];
            }
        }

        return $stockMap;
    }

    /** @return int|false */
    private function parseStock(mixed $raw): int|false
    {
        if ($raw === null) {
            return 0;
        }

        $text = trim((string) $raw);
        if ($text === '') {
            return 0;
        }

        if (preg_match('/^(\d+)(?:\s*(?:unit|pcs|buah))?$/i', $text, $m)) {
            return (int) $m[1];
        }

        if (is_numeric($text)) {
            $val = (float) $text;
            if ($val >= 0 && floor($val) === $val) {
                return (int) $val;
            }
        }

        return false;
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
