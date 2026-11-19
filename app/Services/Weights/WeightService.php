<?php

namespace App\Services\Weights;

use App\Models\AhpCalculation;
use App\Models\WeightSet;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use DomainException;

/**
 * Tiga hal terpisah: bobot hasil AHP (arsip), bobot aktif (dipakai perangkingan), bobot manual (input admin).
 * Bobot aktif = satu WeightSet dengan is_active = true, hanya berubah lewat tindakan eksplisit.
 */
class WeightService
{
    public const TOLERANCE = 0.0001;

    public function activeSet(): ?WeightSet
    {
        return WeightSet::active()->with('items.criterion')->latest('id')->first();
    }

    /** @return array{set: ?WeightSet, matches: bool} matches = himpunan kriteria bobot aktif sama dengan kriteria aktif */
    public function status(Collection $criteria): array
    {
        $set = $this->activeSet();
        $setIds = $set ? $set->items->pluck('criterion_id')->map(fn ($id) => (int) $id)->sort()->values()->all() : [];
        $ids = $criteria->pluck('id')->map(fn ($id) => (int) $id)->sort()->values()->all();

        return ['set' => $set, 'matches' => $set !== null && $setIds === $ids];
    }

    /** Penyesuaian proporsi agar total tepat 1 (6 desimal). Hanya menghitung, tidak menyimpan. */
    public function normalize(array $weights): array
    {
        $total = array_sum($weights);
        if ($total <= 0) {
            throw new DomainException('Total bobot harus lebih dari 0 agar bisa dinormalisasi.');
        }

        $result = array_map(fn ($w) => round($w / $total, 6), $weights);
        $residual = round(1 - array_sum($result), 6);

        if ($residual != 0.0) {
            $largest = array_keys($result, max($result))[0];
            $result[$largest] = round($result[$largest] + $residual, 6);
        }

        return $result;
    }

    /** @param array<int, float> $weights [criterion_id => bobot] */
    public function saveManual(array $weights, ?string $note, ?int $userId): WeightSet
    {
        if ($weights === [] || min($weights) < 0 || abs(array_sum($weights) - 1) > self::TOLERANCE) {
            throw new DomainException('Bobot tidak valid: tidak boleh negatif dan total harus 1.');
        }

        return $this->activate(WeightSet::SOURCE_MANUAL, $weights, $note, $userId, null);
    }

    /** Alasan hasil AHP belum boleh diterapkan, atau null bila boleh. */
    public function applyBlockReason(AhpCalculation $calculation, Collection $criteria): ?string
    {
        if (! $calculation->is_consistent) {
            return 'Hasil AHP ini tidak konsisten (CR di atas 0,10), jadi tidak boleh dijadikan bobot aktif. Perbaiki perbandingan lalu hitung ulang.';
        }

        $current = $criteria->pluck('id')->map(fn ($id) => (int) $id)->all();
        if ($calculation->criterionIds() !== $current) {
            return 'Daftar kriteria aktif sudah berubah sejak perhitungan ini dibuat. Hitung ulang AHP.';
        }

        return null;
    }

    public function applyAhp(AhpCalculation $calculation, Collection $criteria, ?int $userId): WeightSet
    {
        if ($reason = $this->applyBlockReason($calculation, $criteria)) {
            throw new DomainException($reason);
        }

        $weights = $calculation->weights()->get()->pluck('weight', 'criterion_id')->map(fn ($w) => (float) $w)->all();

        return $this->activate(WeightSet::SOURCE_AHP, $weights, "Dari perhitungan AHP #{$calculation->id}", $userId, $calculation->id);
    }

    public static function format(float $value): string
    {
        return rtrim(rtrim(number_format($value, 6, '.', ''), '0'), '.');
    }

    private function activate(string $source, array $weights, ?string $note, ?int $userId, ?int $calculationId): WeightSet
    {
        return DB::transaction(function () use ($source, $weights, $note, $userId, $calculationId) {
            WeightSet::where('is_active', true)->update(['is_active' => false]);

            $set = WeightSet::create([
                'source' => $source,
                'ahp_calculation_id' => $calculationId,
                'note' => $note,
                'is_active' => true,
                'user_id' => $userId,
            ]);

            foreach ($weights as $criterionId => $weight) {
                $set->items()->create(['criterion_id' => $criterionId, 'weight' => round($weight, 8)]);
            }

            return $set;
        });
    }
}