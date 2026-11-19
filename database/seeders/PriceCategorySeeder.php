<?php

namespace Database\Seeders;

use App\Models\PriceCategoryMap;
use Illuminate\Database\Seeder;

/**
 * Pemetaan kategori harga ke interval Rupiah. Interval diturunkan dari TEKS kategori pada data Excel,
 * dan batas antar-kategori (mis. tepat Rp 5 jt) adalah ASUMSI: min inklusif, max eksklusif.
 * Karena itu is_reviewed = false sampai admin meninjaunya. Seeder tidak menimpa data yang sudah ada.
 */
class PriceCategorySeeder extends Seeder
{
    private const CATEGORIES = [
        ['category' => 'Sangat Murah (< Rp 5 Jt)', 'name' => 'Sangat Murah', 'min_price' => 0, 'max_price' => 5_000_000, 'sort_order' => 1],
        ['category' => 'Murah (Rp 5 Jt - Rp 8 Jt)', 'name' => 'Murah', 'min_price' => 5_000_000, 'max_price' => 8_000_000, 'sort_order' => 2],
        ['category' => 'Sedang (Rp 8 Jt - Rp 12 Jt)', 'name' => 'Sedang', 'min_price' => 8_000_000, 'max_price' => 12_000_000, 'sort_order' => 3],
        ['category' => 'Mahal (Rp 12 Jt - Rp 18 Jt)', 'name' => 'Mahal', 'min_price' => 12_000_000, 'max_price' => 18_000_000, 'sort_order' => 4],
        ['category' => 'Sangat Mahal (> Rp 18 Jt)', 'name' => 'Sangat Mahal', 'min_price' => 18_000_000, 'max_price' => null, 'sort_order' => 5],
    ];

    public function run(): void
    {
        foreach (self::CATEGORIES as $row) {
            $category = $row['category'];
            unset($row['category']);

            PriceCategoryMap::firstOrCreate(['category' => $category], $row + ['is_reviewed' => false]);
        }

        $this->command?->info(PriceCategoryMap::count().' kategori harga tersedia.');
    }
}