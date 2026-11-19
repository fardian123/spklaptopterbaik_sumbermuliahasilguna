<?php

namespace App\Services\Ahp;

use App\Models\AhpCalculation;
use App\Models\Criterion;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Menjalankan AHP lalu menyimpannya sebagai snapshot. Tidak menyentuh bobot aktif. */
class AhpCalculationService
{
    public function __construct(private readonly AhpService $ahp)
    {
    }

    /**
     * @param  Collection<int, Criterion>  $criteria  kriteria aktif berurutan
     * @param  array<int, array<int, string>>  $comparisons
     */
    public function run(Collection $criteria, array $comparisons, ?int $userId): AhpCalculation
    {
        $ids = $criteria->pluck('id')->map(fn ($id) => (int) $id)->all();
        $result = $this->ahp->calculate($this->ahp->buildMatrix($ids, $comparisons));
        $ranks = $this->ranks($result['weights']);

        return DB::transaction(function () use ($criteria, $ids, $result, $ranks, $userId) {
            $calculation = AhpCalculation::create([
                'user_id' => $userId,
                'criteria_count' => count($ids),
                'criteria' => $criteria->map(fn (Criterion $c) => ['id' => $c->id, 'code' => $c->code, 'name' => $c->name])->values()->all(),
                'matrix' => $result['matrix'],
                'steps' => Arr::only($result, ['column_sums', 'normalized', 'weights', 'weighted_sum', 'consistency_vector']),
                'lambda_max' => $result['lambda_max'],
                'ci' => $result['ci'],
                'ri' => $result['ri'],
                'cr' => $result['cr'],
                'is_consistent' => $result['is_consistent'],
            ]);

            foreach ($ids as $i => $id) {
                $calculation->weights()->create([
                    'criterion_id' => $id,
                    'weight' => round($result['weights'][$i], 8),
                    'rank' => $ranks[$i],
                ]);
            }

            return $calculation;
        });
    }

    /** Isian awal form: dari perhitungan terakhir yang memakai daftar kriteria yang sama. */
    public function latestComparisons(Collection $criteria): array
    {
        $ids = $criteria->pluck('id')->map(fn ($id) => (int) $id)->all();

        foreach (AhpCalculation::latest('id')->limit(10)->get() as $calculation) {
            if ($calculation->criterionIds() !== $ids) {
                continue;
            }
            $comparisons = [];
            foreach ($ids as $i => $a) {
                foreach ($ids as $j => $b) {
                    if ($i < $j) {
                        $comparisons[$a][$b] = SaatyScale::format((float) $calculation->matrix[$i][$j]);
                    }
                }
            }

            return $comparisons;
        }

        return [];
    }

    /** Peringkat kompetisi: bobot sama berperingkat sama. */
    private function ranks(array $weights): array
    {
        $rounded = array_map(fn ($w) => round($w, 8), $weights);
        $ranks = [];
        foreach ($rounded as $i => $w) {
            $ranks[$i] = 1 + count(array_filter($rounded, fn ($other) => $other > $w));
        }

        return $ranks;
    }
}