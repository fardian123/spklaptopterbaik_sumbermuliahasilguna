<?php

namespace Database\Seeders;

use App\Models\Criterion;
use Illuminate\Database\Seeder;

/**
 * Enam kriteria awal beserta skala 1-5 dari lembar Excel pengguna.
 * Memakai firstOrCreate: perubahan admin tidak ditimpa saat seeder dijalankan ulang.
 *
 * Catatan skala:
 *  - C1 sudah dibalik di Excel (5 = Sangat Murah), jadi berstatus BENEFIT ("Kemurahan harga").
 *  - Skor GPU 2 tidak dipakai data awal (tidak ada kelas GPU bernilai 2 di Excel).
 */
class CriteriaSeeder extends Seeder
{
    private const CRITERIA = [
        ['code' => 'C1', 'name' => 'Kemurahan harga', 'type' => 'benefit', 'source_attribute' => 'price_category', 'sort_order' => 1,
            'description' => 'Skala 1-5 dari Excel: 5 = Sangat Murah, 1 = Sangat Mahal (nilai lebih tinggi lebih baik).'],
        ['code' => 'C2', 'name' => 'Performa prosesor', 'type' => 'benefit', 'source_attribute' => 'processor', 'sort_order' => 2,
            'description' => 'Skala 1-5 berdasarkan kelas prosesor.'],
        ['code' => 'C3', 'name' => 'Kapasitas RAM', 'type' => 'benefit', 'source_attribute' => 'ram_gb', 'sort_order' => 3,
            'description' => 'Skala 1-5 berdasarkan ambang kapasitas RAM (GB).'],
        ['code' => 'C4', 'name' => 'Kapasitas storage', 'type' => 'benefit', 'source_attribute' => 'storage_gb', 'sort_order' => 4,
            'description' => 'Skala 1-5 berdasarkan ambang kapasitas storage (GB).'],
        ['code' => 'C5', 'name' => 'Performa GPU', 'type' => 'benefit', 'source_attribute' => 'gpu', 'sort_order' => 5,
            'description' => 'Skala 1-5 berdasarkan kelas GPU pada data, bukan asumsi dedicated selalu lebih baik.'],
        ['code' => 'C6', 'name' => 'Kualitas layar', 'type' => 'benefit', 'source_attribute' => 'screen', 'sort_order' => 6,
            'description' => 'Skala 1-5 berdasarkan kelas layar pada data.'],
    ];

    /** [teks atribut persis, skor] */
    private const EXACT_MAPS = [
        'C1' => [
            ['Sangat Murah (< Rp 5 Jt)', 5],
            ['Murah (Rp 5 Jt - Rp 8 Jt)', 4],
            ['Sedang (Rp 8 Jt - Rp 12 Jt)', 3],
            ['Mahal (Rp 12 Jt - Rp 18 Jt)', 2],
            ['Sangat Mahal (> Rp 18 Jt)', 1],
        ],
        'C2' => [
            ['Intel N-Series / Celeron', 1],
            ['Core i3 / R3 / C3', 2],
            ['Core i3 / R3', 2],
            ['Core i5 / R5 / Ultra 5', 3],
            ['Core i7 / R7 / Ultra 7', 4],
            ['Core Ultra 9 / R9', 5],
        ],
        'C5' => [
            ['Integrated Intel / AMD', 1],
            ['NVIDIA RTX 3050 / 2050', 3],
            ['NVIDIA RTX 4050 / 5050', 4],
            ['NVIDIA RTX 4060 / 5060', 5],
        ],
        'C6' => [
            ['14.0" HD / FHD', 1],
            ['14.0" WUXGA / IPS', 2],
            ['15.6" - 16.0" IPS / FHD', 3],
            ['14.0" - 16.0" OLED / Touch', 4],
        ],
    ];

    /** [ambang minimum (GB), skor]: skor dari ambang tertinggi yang terpenuhi. */
    private const MIN_MAPS = [
        'C3' => [[4, 1], [8, 2], [16, 3], [32, 4]],
        'C4' => [[256, 1], [512, 2], [1024, 3]],
    ];

    public function run(): void
    {
        foreach (self::CRITERIA as $row) {
            $code = $row['code'];
            unset($row['code']);

            $criterion = Criterion::firstOrCreate(['code' => $code], $row + ['is_active' => true]);

            foreach (self::EXACT_MAPS[$code] ?? [] as [$text, $score]) {
                $criterion->valueMaps()->firstOrCreate(
                    ['match_type' => 'exact', 'match_text' => $text],
                    ['score' => $score]
                );
            }

            foreach (self::MIN_MAPS[$code] ?? [] as [$number, $score]) {
                $criterion->valueMaps()->firstOrCreate(
                    ['match_type' => 'min', 'match_number' => $number],
                    ['score' => $score]
                );
            }
        }

        $this->command?->info(Criterion::count().' kriteria tersedia.');
    }
}