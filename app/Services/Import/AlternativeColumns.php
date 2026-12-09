<?php

namespace App\Services\Import;

/** Definisi kolom berkas import/export alternatif. Header dicocokkan lewat nama alternatif (huruf kecil, tanpa tanda baca). */
final class AlternativeColumns
{
    /** field => [label di template, wajib, alias ternormalisasi] */
    public const FIELDS = [
        'code' => ['Kode', true, ['kode', 'code']],
        'vendor' => ['Vendor', true, ['vendor', 'merek', 'brand']],
        'product_title' => ['Nama Produk', true, ['nama produk', 'nama', 'product title', 'judul produk', 'produk', 'nama produk laptop product title']],
        'sku' => ['SKU', true, ['sku']],
        'processor' => ['Prosesor', true, ['prosesor', 'processor', 'cpu', 'prosesor cpu']],
        'ram_gb' => ['RAM (GB)', true, ['ram gb', 'ram']],
        'storage_gb' => ['Storage (GB)', true, ['storage gb', 'storage', 'penyimpanan']],
        'gpu' => ['GPU', true, ['gpu', 'kartu grafis', 'kartu grafis gpu']],
        'screen' => ['Layar', true, ['layar', 'screen', 'display']],
        'price_category' => ['Kategori Harga', true, ['kategori harga', 'price category']],
        'target_segment' => ['Segmen Target', true, ['segmen target', 'segmen', 'target segment']],
        'actual_price' => ['Harga Aktual', false, ['harga aktual', 'harga', 'actual price']],
        'stock' => ['Stok', false, ['stok', 'stock', 'jumlah stok', 'qty', 'stok laptop', 'stok unit']],
        'is_active' => ['Aktif', false, ['aktif', 'status aktif', 'is active']],
        'needs_review' => ['Perlu Ditinjau', false, ['perlu ditinjau', 'needs review']],
        'review_note' => ['Catatan Tinjauan', false, ['catatan tinjauan', 'catatan', 'review note']],
    ];

    public static function normalize(?string $header): string
    {
        $value = mb_strtolower(trim((string) $header));

        return trim(preg_replace('/[^a-z0-9]+/', ' ', $value));
    }

    /** @return list<string> */
    public static function labels(): array
    {
        return array_map(fn ($def) => $def[0], array_values(self::FIELDS));
    }

    /** @return list<string> nama field wajib */
    public static function required(): array
    {
        return array_keys(array_filter(self::FIELDS, fn ($def) => $def[1]));
    }

    /**
     * @param  list<string|null>  $cells
     * @return array<string,int> field => indeks kolom
     */
    public static function mapHeader(array $cells): array
    {
        $map = [];
        foreach ($cells as $index => $cell) {
            $name = self::normalize($cell);
            if ($name === '') {
                continue;
            }
            foreach (self::FIELDS as $field => $def) {
                if (! isset($map[$field]) && in_array($name, $def[2], true)) {
                    $map[$field] = $index;
                    break;
                }
            }
        }

        return $map;
    }
}