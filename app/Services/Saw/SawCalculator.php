<?php

namespace App\Services\Saw;

use InvalidArgumentException;

/**
 * Perhitungan SAW murni (tanpa database).
 *  - Benefit: r = x / max. Bila max = 0 (semua nol), r = 0.
 *  - Cost:    r = min / x. Bila x = 0 (maka min = 0), r = 1 (nilai terbaik).
 *  - V = jumlah (w x r).
 *  - Peringkat kompetisi pada skor yang dibulatkan 8 desimal: skor sama, peringkat sama (1, 1, 3).
 *    Urutan tampil di antara skor sama mengikuti kunci (kode) secara natural.
 * Nilai null, bukan angka, atau negatif ditolak; tidak ada nilai yang ditebak.
 */
final class SawCalculator
{
    /**
     * @param  list<array{id:int,type:string,weight:float}>  $criteria
     * @param  array<int|string, array<int, float|int|null>>  $values  [kunci alternatif => [criterion_id => nilai]]
     * @return array{stats: array<int, array{max:float,min:float}>, alternatives: array<int|string, array{normalized: array<int,float>, weighted: array<int,float>, score: float, rank: int}>, order: list<int|string>}
     */
    public function calculate(array $criteria, array $values): array
    {
        if ($criteria === []) {
            throw new InvalidArgumentException('Kriteria kosong.');
        }
        if ($values === []) {
            throw new InvalidArgumentException('Tidak ada alternatif untuk dihitung.');
        }

        foreach ($criteria as $c) {
            if (! in_array($c['type'], ['benefit', 'cost'], true)) {
                throw new InvalidArgumentException("Tipe kriteria #{$c['id']} tidak dikenal.");
            }
            if ($c['weight'] < 0) {
                throw new InvalidArgumentException("Bobot kriteria #{$c['id']} negatif.");
            }
        }

        $stats = [];
        foreach ($criteria as $c) {
            $column = [];
            foreach ($values as $key => $row) {
                $v = $row[$c['id']] ?? null;
                if ($v === null || ! is_numeric($v)) {
                    throw new InvalidArgumentException("Nilai kriteria #{$c['id']} untuk alternatif {$key} kosong.");
                }
                if ($v < 0) {
                    throw new InvalidArgumentException("Nilai kriteria #{$c['id']} untuk alternatif {$key} negatif.");
                }
                $column[] = (float) $v;
            }
            $stats[$c['id']] = ['max' => max($column), 'min' => min($column)];
        }

        $out = [];
        foreach ($values as $key => $row) {
            $normalized = [];
            $weighted = [];
            $score = 0.0;

            foreach ($criteria as $c) {
                $x = (float) $row[$c['id']];

                if ($c['type'] === 'benefit') {
                    $r = $stats[$c['id']]['max'] > 0 ? $x / $stats[$c['id']]['max'] : 0.0;
                } else {
                    $r = $x == 0.0 ? 1.0 : $stats[$c['id']]['min'] / $x;
                }

                $normalized[$c['id']] = $r;
                $weighted[$c['id']] = $c['weight'] * $r;
                $score += $weighted[$c['id']];
            }

            $out[$key] = ['normalized' => $normalized, 'weighted' => $weighted, 'score' => $score, 'rank' => 0];
        }

        $order = array_keys($out);
        usort($order, function ($a, $b) use ($out) {
            $byScore = round($out[$b]['score'], 8) <=> round($out[$a]['score'], 8);

            return $byScore !== 0 ? $byScore : strnatcmp((string) $a, (string) $b);
        });

        $rounded = array_map(fn ($row) => round($row['score'], 8), $out);
        foreach ($out as $key => $row) {
            $out[$key]['rank'] = 1 + count(array_filter($rounded, fn ($other) => $other > $rounded[$key]));
        }

        return ['stats' => $stats, 'alternatives' => $out, 'order' => $order];
    }
}