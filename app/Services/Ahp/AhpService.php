<?php

namespace App\Services\Ahp;

use InvalidArgumentException;

/**
 * Perhitungan AHP murni (tanpa database): bobot prioritas, lambda max, CI, CR.
 * Konsisten bila CR <= 0,10. Untuk n = 1 dan 2, RI = 0 sehingga otomatis konsisten.
 */
final class AhpService
{
    public const MAX_CRITERIA = 10;
    public const CR_LIMIT = 0.10;

    /** Random Index Saaty. */
    public const RI = [1 => 0.0, 2 => 0.0, 3 => 0.58, 4 => 0.90, 5 => 1.12, 6 => 1.24, 7 => 1.32, 8 => 1.41, 9 => 1.45, 10 => 1.49];

    /**
     * Membangun matriks penuh dari segitiga atas.
     *
     * @param  list<int>  $ids  id kriteria sesuai urutan baris/kolom
     * @param  array<int, array<int, string>>  $comparisons  [idBaris][idKolom] => teks skala Saaty, untuk baris < kolom
     * @return list<list<float>>
     */
    public function buildMatrix(array $ids, array $comparisons): array
    {
        $ids = array_values($ids);
        $n = count($ids);
        $matrix = array_fill(0, $n, array_fill(0, $n, 1.0));

        for ($i = 0; $i < $n; $i++) {
            for ($j = $i + 1; $j < $n; $j++) {
                $label = $comparisons[$ids[$i]][$ids[$j]] ?? null;
                $value = $label === null ? null : SaatyScale::parse((string) $label);
                if ($value === null) {
                    throw new InvalidArgumentException("Perbandingan kriteria #{$ids[$i]} dengan #{$ids[$j]} belum diisi atau tidak valid.");
                }
                $matrix[$i][$j] = $value;
                $matrix[$j][$i] = 1 / $value;
            }
        }

        return $matrix;
    }

    /**
     * @param  list<list<float>>  $matrix
     * @return array{n:int,matrix:list<list<float>>,column_sums:list<float>,normalized:list<list<float>>,weights:list<float>,weighted_sum:list<float>,consistency_vector:list<float>,lambda_max:float,ci:float,ri:float,cr:float,is_consistent:bool}
     */
    public function calculate(array $matrix): array
    {
        $matrix = array_values(array_map('array_values', $matrix));
        $n = count($matrix);

        if ($n < 1 || $n > self::MAX_CRITERIA) {
            throw new InvalidArgumentException('Jumlah kriteria harus 1 sampai '.self::MAX_CRITERIA.'.');
        }

        for ($i = 0; $i < $n; $i++) {
            if (count($matrix[$i]) !== $n) {
                throw new InvalidArgumentException('Matriks harus persegi.');
            }
            if (abs($matrix[$i][$i] - 1) > 1e-9) {
                throw new InvalidArgumentException('Diagonal matriks harus bernilai 1.');
            }
            for ($j = 0; $j < $n; $j++) {
                if ($matrix[$i][$j] <= 0) {
                    throw new InvalidArgumentException('Semua nilai matriks harus positif.');
                }
                if (abs($matrix[$i][$j] * $matrix[$j][$i] - 1) > 1e-6) {
                    throw new InvalidArgumentException('Matriks harus resiprokal (a_ji = 1 / a_ij).');
                }
            }
        }

        $columnSums = array_fill(0, $n, 0.0);
        for ($i = 0; $i < $n; $i++) {
            for ($j = 0; $j < $n; $j++) {
                $columnSums[$j] += $matrix[$i][$j];
            }
        }

        $normalized = [];
        $weights = [];
        for ($i = 0; $i < $n; $i++) {
            $rowSum = 0.0;
            for ($j = 0; $j < $n; $j++) {
                $normalized[$i][$j] = $matrix[$i][$j] / $columnSums[$j];
                $rowSum += $normalized[$i][$j];
            }
            $weights[$i] = $rowSum / $n;
        }

        $weightedSum = [];
        $consistency = [];
        for ($i = 0; $i < $n; $i++) {
            $sum = 0.0;
            for ($j = 0; $j < $n; $j++) {
                $sum += $matrix[$i][$j] * $weights[$j];
            }
            $weightedSum[$i] = $sum;
            $consistency[$i] = $sum / $weights[$i];
        }

        $lambda = array_sum($consistency) / $n;
        $ci = $n > 1 ? max(0.0, ($lambda - $n) / ($n - 1)) : 0.0;
        $ri = self::RI[$n];
        $cr = $ri > 0 ? $ci / $ri : 0.0;

        return [
            'n' => $n,
            'matrix' => $matrix,
            'column_sums' => $columnSums,
            'normalized' => $normalized,
            'weights' => $weights,
            'weighted_sum' => $weightedSum,
            'consistency_vector' => $consistency,
            'lambda_max' => $lambda,
            'ci' => $ci,
            'ri' => $ri,
            'cr' => $cr,
            'is_consistent' => $ri == 0.0 || $cr <= self::CR_LIMIT + 1e-12,
        ];
    }
}