<?php

namespace App\Services\Criteria;

use App\Models\Alternative;
use App\Models\AlternativeCriterionValue;
use App\Models\Criterion;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Menyimpan nilai kriteria per alternatif (tabel alternative_criteria_values).
 * Nilai "auto" dihitung dari pemetaan; nilai "manual" adalah override admin dan tidak ditimpa
 * saat sinkronisasi otomatis.
 */
class AlternativeValueService
{
    public function __construct(private readonly CriterionValueMapper $mapper)
    {
    }

    /** Kriteria aktif lengkap dengan peta nilainya, urut sesuai sort_order. */
    public function activeCriteria(): EloquentCollection
    {
        return Criterion::active()->ordered()->with('valueMaps')->get();
    }

    /**
     * @param  Collection|null  $criteria  default: semua kriteria aktif
     * @param  array<int, float|null>  $manual  [criterion_id => nilai]. Nilai null = kembalikan ke otomatis.
     *                                          Kunci yang tidak ada = pertahankan keadaan sekarang.
     */
    public function sync(Alternative $alternative, ?Collection $criteria = null, array $manual = []): void
    {
        $criteria ??= $this->activeCriteria();

        DB::transaction(function () use ($alternative, $criteria, $manual) {
            $existing = $alternative->criterionValues()->get()->keyBy('criterion_id');

            foreach ($criteria as $criterion) {
                $row = $existing->get($criterion->id);

                if (array_key_exists($criterion->id, $manual) && $manual[$criterion->id] !== null) {
                    $value = (float) $manual[$criterion->id];
                    $source = 'manual';
                } elseif (! array_key_exists($criterion->id, $manual) && $row?->source === 'manual') {
                    continue; // pertahankan override manual
                } else {
                    $value = $this->mapper->score($criterion, $alternative);
                    $source = 'auto';
                }

                AlternativeCriterionValue::updateOrCreate(
                    ['alternative_id' => $alternative->id, 'criterion_id' => $criterion->id],
                    ['value' => $value, 'source' => $source]
                );
            }
        });
    }

    /** Hitung ulang satu kriteria untuk semua alternatif (setelah pemetaan/sumber berubah). */
    public function syncCriterion(Criterion $criterion): void
    {
        $criterion->load('valueMaps');

        Alternative::query()->chunkById(100, function ($chunk) use ($criterion) {
            foreach ($chunk as $alternative) {
                $this->sync($alternative, collect([$criterion]));
            }
        });
    }

    /** True bila semua kriteria yang diberikan punya nilai (tidak null). Memakai relasi yang sudah di-load. */
    public function isComplete(Alternative $alternative, Collection $criteria): bool
    {
        $filled = $alternative->criterionValues->whereNotNull('value')->pluck('criterion_id');

        return $criteria->every(fn (Criterion $criterion) => $filled->contains($criterion->id));
    }
}