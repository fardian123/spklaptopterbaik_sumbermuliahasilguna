<?php

namespace App\Services\Import;

use App\Enums\TargetSegment;
use App\Models\Alternative;
use App\Models\PriceCategoryMap;
use App\Services\Alternatives\SpecParser;
use App\Services\Criteria\AlternativeValueService;
use App\Services\Criteria\CriterionValueMapper;
use App\Services\Export\CellSanitizer;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Analisis (pratinjau) dan penyimpanan import alternatif.
 * Kunci pencocokan: kode (tanpa membedakan huruf besar/kecil). Satu baris error membatalkan seluruh import.
 */
class AlternativeImportService
{
    public const POLICIES = [
        'reject' => 'Tolak',
        'skip' => 'Lewati',
        'update' => 'Perbarui',
    ];

    public function __construct(
        private readonly SpreadsheetReader $reader,
        private readonly AlternativeValueService $values,
    ) {
    }

    /**
     * @return array{rows:list<array<string,mixed>>,summary:array{total:int,create:int,update:int,skip:int,error:int},policy:string}
     *
     * @throws ImportFileException
     */
    public function analyze(string $path, string $extension, string $policy): array
    {
        if (!isset(self::POLICIES[$policy])) {
            throw new InvalidArgumentException('Kebijakan konflik tidak dikenal.');
        }

        $records = $this->reader->records($path, $extension);

        $categoryIndex = [];
        foreach (PriceCategoryMap::all() as $map) {
            $categoryIndex[$this->categoryKey($map->category)] = $map->category;
            $categoryIndex[$this->categoryKey($map->name)] ??= $map->category;
        }

        $existing = Alternative::query()->get(['id', 'code', 'sku'])->keyBy(fn($a) => $this->key($a->code));
        $skuOwner = [];
        foreach ($existing as $a) {
            $skuOwner[$this->key($a->sku)] = $a->code;
        }

        $rows = [];
        $summary = ['total' => 0, 'create' => 0, 'update' => 0, 'skip' => 0, 'error' => 0];
        $seenCode = [];
        $seenSku = [];

        foreach ($records as $record) {
            [$payload, $errors] = $this->validateRecord($record['data'], $categoryIndex);
            $code = $payload['code'] ?? ($record['data']['code'] ?? '');
            $sku = $payload['sku'] ?? null;

            if (isset($payload['code'])) {
                $k = $this->key($payload['code']);
                if (isset($seenCode[$k])) {
                    $errors[] = "Kode ganda dengan baris {$seenCode[$k]}.";
                } else {
                    $seenCode[$k] = $record['line'];
                }
            }
            if ($sku !== null) {
                $k = $this->key($sku);
                if (isset($seenSku[$k])) {
                    $errors[] = "SKU ganda dengan baris {$seenSku[$k]}.";
                } else {
                    $seenSku[$k] = $record['line'];
                }
            }

            $action = 'error';
            $existingId = null;

            if ($errors === []) {
                $match = $existing->get($this->key($payload['code']));

                if ($match) {
                    $existingId = $match->id;
                    if ($policy === 'reject') {
                        $errors[] = 'Kode sudah ada di database (kebijakan: Tolak). Pilih "Lewati" atau "Perbarui" bila tetap ingin mengimpor.';
                    } elseif ($policy === 'skip') {
                        $action = 'skip';
                    } else {
                        $action = 'update';
                    }
                } else {
                    $action = 'create';
                }

                if (in_array($action, ['create', 'update'], true)) {
                    $owner = $skuOwner[$this->key($payload['sku'])] ?? null;
                    if ($owner !== null && $this->key($owner) !== $this->key($payload['code'])) {
                        $errors[] = "SKU sudah dipakai alternatif {$owner}.";
                    }
                }

                if ($errors !== []) {
                    $action = 'error';
                }
            }

            $summary['total']++;
            $summary[$action]++;
            $rows[] = [
                'line' => $record['line'],
                'code' => (string) $code,
                'action' => $action,
                'errors' => $errors,
                'payload' => $payload,
                'existing_id' => $existingId,
            ];
        }

        return ['rows' => $rows, 'summary' => $summary, 'policy' => $policy];
    }

    /**
     * @return array{created:int,updated:int,skipped:int}
     *
     * @throws ImportFileException
     */
    public function commit(string $path, string $extension, string $policy): array
    {
        $analysis = $this->analyze($path, $extension, $policy);
        $s = $analysis['summary'];

        if ($s['error'] > 0) {
            throw new ImportFileException('Masih ada baris bermasalah. Perbaiki berkas lalu unggah ulang.');
        }
        if ($s['create'] + $s['update'] === 0) {
            throw new ImportFileException('Tidak ada baris yang akan disimpan.');
        }

        $criteria = $this->values->activeCriteria();

        DB::transaction(function () use ($analysis, $criteria) {
            foreach ($analysis['rows'] as $row) {
                if ($row['action'] === 'create') {
                    $alternative = Alternative::create($row['payload'] + ['stock' => 0, 'is_active' => true, 'needs_review' => false]);
                } elseif ($row['action'] === 'update') {
                    $alternative = Alternative::findOrFail($row['existing_id']);
                    $alternative->update($row['payload']);
                } else {
                    continue;
                }

                $this->values->sync($alternative, $criteria);
            }
        });

        return ['created' => $s['create'], 'updated' => $s['update'], 'skipped' => $s['skip']];
    }

    /**
     * @param  array<string,?string>  $data
     * @param  array<string,string>  $categoryIndex
     * @return array{0:array<string,mixed>,1:list<string>}
     */
        /** Kunci pencocokan kategori: hanya huruf dan angka, tahan terhadap beda spasi, tanda hubung, dan kurung. */
    private function categoryKey(string $text): string
    {
        return preg_replace('/[^\p{L}\p{N}]+/u', '', CriterionValueMapper::normalize($text)) ?? '';
    }
    private function validateRecord(array $data, array $categoryIndex): array
    {
        $errors = [];
        $payload = [];
        $raw = fn(string $f) => CellSanitizer::fromImport($data[$f] ?? null);

        $text = function (string $field, string $label, int $max) use ($raw, &$errors, &$payload) {
            $value = $raw($field);
            if ($value === null) {
                $errors[] = "{$label} wajib diisi.";

                return;
            }
            if (mb_strlen($value) > $max) {
                $errors[] = "{$label} maksimal {$max} karakter.";

                return;
            }
            if (CellSanitizer::looksLikeFormula($value)) {
                $errors[] = "{$label} tidak boleh diawali tanda = atau @.";

                return;
            }
            $payload[$field] = $value;
        };

        $text('code', 'Kode', 20);
        if (isset($payload['code']) && !preg_match('/^[A-Za-z0-9._-]+$/', $payload['code'])) {
            $errors[] = 'Kode hanya boleh berisi huruf, angka, titik, garis bawah, dan strip.';
            unset($payload['code']);
        }
        $text('vendor', 'Vendor', 100);
        $text('product_title', 'Nama produk', 255);
        $text('sku', 'SKU', 50);
        $text('processor', 'Prosesor', 100);
        $text('gpu', 'GPU', 100);
        $text('screen', 'Layar', 100);

        foreach (['ram_gb' => 'RAM', 'storage_gb' => 'Storage'] as $field => $label) {
            $value = $raw($field);
            $gb = $value === null ? null : SpecParser::toGb($value);
            if ($gb === null || $gb < 1) {
                $errors[] = $value === null
                    ? "{$label} wajib diisi."
                    : "{$label} tidak terbaca ('{$value}'). Contoh: 16, 16 GB, atau 1 TB.";
            } else {
                $payload[$field] = $gb;
            }
        }

        $category = $raw('price_category');
        if ($category === null) {
            $errors[] = 'Kategori harga wajib diisi.';
        } elseif (!isset($categoryIndex[$this->categoryKey($category)])) {
            $hidden = preg_match('/[\x{200B}-\x{200D}\x{2060}\x{FEFF}\x{00AD}\x{00A0}\x{202F}]/u', $category) === 1
                ? ' Teks mengandung karakter tak kasatmata; ketik ulang kategori atau salin dari daftar pilihan.'
                : '';
            $errors[] = "Kategori harga tidak dikenal ('{$category}'). Pilihan: "
                . implode('; ', array_values(array_unique($categoryIndex))) . '.' . $hidden;
        } else {
            $payload['price_category'] = $categoryIndex[$this->categoryKey($category)];
        }

        $segmentText = $raw('target_segment');
        if ($segmentText === null) {
            $errors[] = 'Segmen target wajib diisi.';
        } elseif (($segment = TargetSegment::fromLabel($segmentText)) === null) {
            $errors[] = "Segmen target tidak dikenal ('{$segmentText}'). Pilihan: " . implode('; ', TargetSegment::values()) . '.';
        } else {
            $payload['target_segment'] = $segment;
        }

        // Kolom opsional: sel kosong berarti "tidak diubah" (atau nilai bawaan saat membuat baru).
        $price = $raw('actual_price');
        if ($price !== null) {
            if (is_numeric($price) && $price >= 0) {
                $payload['actual_price'] = (int) round((float) $price);
            } elseif (preg_match('/^\d{1,3}(\.\d{3})+$/', $price)) {
                $payload['actual_price'] = (int) str_replace('.', '', $price);
            } else {
                $errors[] = "Harga aktual tidak valid ('{$price}'). Isi angka tanpa simbol, mis. 12500000.";
            }
        }

        $stock = $raw('stock');
        if ($stock !== null) {
            if (preg_match('/^(\d+)(?:\s*(?:unit|pcs|buah))?$/i', $stock, $m)) {
                $val = (int) $m[1];
            } elseif (is_numeric($stock) && (float) $stock >= 0 && floor((float) $stock) === (float) $stock) {
                $val = (int) $stock;
            } else {
                $val = null;
            }

            if ($val === null || $val > 1000000) {
                $errors[] = "Stok tidak valid ('{$stock}'). Isi bilangan bulat minimal 0.";
            } else {
                $payload['stock'] = $val;
            }
        }

        foreach (['is_active' => 'Aktif', 'needs_review' => 'Perlu ditinjau'] as $field => $label) {
            $value = $raw($field);
            if ($value === null) {
                continue;
            }
            $bool = $this->bool($value);
            if ($bool === null) {
                $errors[] = "{$label} harus diisi Ya atau Tidak ('{$value}').";
            } else {
                $payload[$field] = $bool;
            }
        }

        $note = $raw('review_note');
        if ($note !== null) {
            if (mb_strlen($note) > 255) {
                $errors[] = 'Catatan tinjauan maksimal 255 karakter.';
            } elseif (CellSanitizer::looksLikeFormula($note)) {
                $errors[] = 'Catatan tinjauan tidak boleh diawali tanda = atau @.';
            } else {
                $payload['review_note'] = $note;
            }
        }

        return [$payload, $errors];
    }

    private function bool(string $value): ?bool
    {
        return match (mb_strtolower($value)) {
            'ya', 'y', '1', 'true', 'yes', 'aktif' => true,
            'tidak', 't', 'tdk', '0', 'false', 'no', 'nonaktif' => false,
            default => null,
        };
    }

    private function key(?string $value): string
    {
        return mb_strtolower(trim((string) $value));
    }
}