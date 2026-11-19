<?php

namespace App\Services\Saw;

use App\Models\Alternative;
use App\Models\Criterion;
use App\Models\SawResultDetail;
use App\Models\SawRun;
use App\Models\WeightSet;
use App\Services\Weights\WeightService;
use Illuminate\Support\Facades\DB;

/**
 * Menyiapkan masukan, menjalankan SAW global, menyimpan snapshot, dan mendeteksi kedaluwarsa.
 * Hasil publik (Fase 7) wajib lewat latestValidRun(): hanya run terbaru yang sidik jarinya masih cocok.
 */
class SawService
{
    public function __construct(
        private readonly WeightService $weights,
        private readonly SawCalculator $calculator,
    ) {
    }

    /**
     * @return array{criteria:\Illuminate\Database\Eloquent\Collection,set:?WeightSet,alternatives:\Illuminate\Database\Eloquent\Collection,included:\Illuminate\Support\Collection,excluded:list<array{alternative:Alternative,missing:list<string>}>,problems:list<string>}
     */
    public function prepare(): array
    {
        $criteria = Criterion::active()->ordered()->get();
        $status = $this->weights->status($criteria);
        $set = $status['set'];
        $alternatives = Alternative::where('is_active', true)->with('criterionValues')->orderBy('id')->get();

        $problems = [];
        if ($criteria->isEmpty()) {
            $problems[] = 'Belum ada kriteria aktif.';
        }
        if (!$set) {
            $problems[] = 'Belum ada bobot aktif. Atur bobot di halaman Bobot Kriteria.';
        } elseif (!$status['matches']) {
            $problems[] = 'Bobot aktif tidak cocok dengan kriteria aktif saat ini. Atur ulang bobot.';
        } elseif (abs($set->items->sum('weight') - 1) > WeightService::TOLERANCE) {
            $problems[] = 'Total bobot aktif tidak sama dengan 1. Atur ulang bobot.';
        }

        $included = collect();
        $excluded = [];
        foreach ($alternatives as $alternative) {
            $missing = [];
            foreach ($criteria as $criterion) {
                $row = $alternative->criterionValues->firstWhere('criterion_id', $criterion->id);
                if ($row === null || $row->value === null) {
                    $missing[] = $criterion->code;
                }
            }
            if ($missing === []) {
                $included->push($alternative);
            } else {
                $excluded[] = ['alternative' => $alternative, 'missing' => $missing];
            }
        }

        if ($alternatives->isEmpty()) {
            $problems[] = 'Belum ada alternatif aktif.';
        } elseif ($included->isEmpty()) {
            $problems[] = 'Tidak ada alternatif aktif dengan nilai kriteria lengkap.';
        }

        return compact('criteria', 'set', 'alternatives', 'included', 'excluded', 'problems');
    }

    /** Sidik jari semua masukan yang memengaruhi skor, peringkat, dan penyaringan publik. */
    public function fingerprint(?array $prep = null): string
    {
        $prep ??= $this->prepare();
        $criteriaIds = $prep['criteria']->pluck('id')->map(fn($id) => (int) $id)->all();

        $payload = [
            'criteria' => $prep['criteria']->map(fn($c) => [(int) $c->id, $c->type->value])->values()->all(),
            'weights' => $prep['set']
                ? $prep['set']->items->sortBy('criterion_id')->map(fn($i) => [(int) $i->criterion_id, round((float) $i->weight, 8)])->values()->all()
                : [],
            'alternatives' => $prep['alternatives']->sortBy('id')->map(function ($a) use ($criteriaIds) {
                $values = $a->criterionValues
                    ->filter(fn($v) => in_array((int) $v->criterion_id, $criteriaIds, true))
                    ->sortBy('criterion_id')
                    ->map(fn($v) => [(int) $v->criterion_id, $v->value === null ? null : round((float) $v->value, 4)])
                    ->values()->all();

                return [(int) $a->id, $a->target_segment->value, $a->price_category, $values];
            })->values()->all(),
        ];

        return hash('sha256', json_encode($payload));
    }

    public function latestRun(): ?SawRun
    {
        return SawRun::latest('id')->first();
    }

    public function isStale(SawRun $run, ?array $prep = null): bool
    {
        return $run->data_fingerprint !== $this->fingerprint($prep);
    }

    /** @return string current | stale | archive */
    public function stateOf(SawRun $run, ?array $prep = null): string
    {
        if ($run->id !== (int) SawRun::max('id')) {
            return 'archive';
        }

        return $this->isStale($run, $prep) ? 'stale' : 'current';
    }

    /** Run terbaru bila masih sesuai data dan bobot saat ini; selain itu null (Fase 7 tampilkan "sedang diperbarui"). */
    public function latestValidRun(): ?SawRun
    {
        $run = $this->latestRun();

        return $run && !$this->isStale($run) ? $run : null;
    }

    /**
     * Peringkat dalam segmen dihitung dari skor global (tanpa normalisasi ulang).
     *
     * @param  \Illuminate\Support\Collection<int, \App\Models\SawResult>  $results
     * @return array<int, int> [saw_result_id => peringkat segmen]
     */
    public function segmentRanks($results): array
    {
        $ranks = [];
        foreach ($results->groupBy('target_segment') as $group) {
            $scores = $group->map(fn($r) => round($r->score, 8))->all();
            foreach ($group as $r) {
                $ranks[$r->id] = 1 + count(array_filter($scores, fn($s) => $s > round($r->score, 8)));
            }
        }

        return $ranks;
    }
    /** @throws SawNotReadyException */
    public function calculate(?int $userId): SawRun
    {
        $prep = $this->prepare();
        if ($prep['problems'] !== []) {
            throw new SawNotReadyException($prep['problems']);
        }

        $criteria = $prep['criteria'];
        $set = $prep['set'];

        $criteriaCalc = $criteria->map(fn(Criterion $c) => [
            'id' => $c->id,
            'type' => $c->type->value,
            'weight' => (float) $set->items->firstWhere('criterion_id', $c->id)->weight,
        ])->values()->all();

        $values = [];
        $byCode = [];
        foreach ($prep['included'] as $alternative) {
            $byCode[$alternative->code] = $alternative;
            foreach ($criteria as $c) {
                $values[$alternative->code][$c->id] = (float) $alternative->criterionValues->firstWhere('criterion_id', $c->id)->value;
            }
        }

        $result = $this->calculator->calculate($criteriaCalc, $values);
        $fingerprint = $this->fingerprint($prep);

        return DB::transaction(function () use ($prep, $criteria, $criteriaCalc, $values, $result, $byCode, $set, $userId, $fingerprint) {
            $snapshot = [];
            foreach ($criteria as $i => $c) {
                $snapshot[] = [
                    'id' => $c->id,
                    'code' => $c->code,
                    'name' => $c->name,
                    'type' => $c->type->value,
                    'weight' => round($criteriaCalc[$i]['weight'], 8),
                    'max' => $result['stats'][$c->id]['max'],
                    'min' => $result['stats'][$c->id]['min'],
                ];
            }

            $excluded = array_map(fn($row) => [
                'code' => $row['alternative']->code,
                'vendor' => $row['alternative']->vendor,
                'product_title' => $row['alternative']->product_title,
                'missing' => $row['missing'],
            ], $prep['excluded']);

            $run = SawRun::create([
                'user_id' => $userId,
                'weight_set_id' => $set->id,
                'data_fingerprint' => $fingerprint,
                'alternatives_count' => count($byCode),
                'excluded_count' => count($excluded),
                'criteria' => $snapshot,
                'excluded' => $excluded,
            ]);

            $details = [];
            foreach ($result['order'] as $code) {
                $alternative = $byCode[$code];
                $row = $result['alternatives'][$code];

                $saved = $run->results()->create([
                    'alternative_id' => $alternative->id,
                    'alternative_code' => $alternative->code,
                    'vendor' => $alternative->vendor,
                    'product_title' => $alternative->product_title,
                    'target_segment' => $alternative->target_segment->value,
                    'price_category' => $alternative->price_category,
                    'needs_review' => (bool) $alternative->needs_review,
                    'rank' => $row['rank'],
                    'score' => round($row['score'], 8),
                ]);

                foreach ($criteria as $c) {
                    $details[] = [
                        'saw_result_id' => $saved->id,
                        'criterion_id' => $c->id,
                        'value' => $values[$alternative->code][$c->id],
                        'normalized' => round($row['normalized'][$c->id], 8),
                        'weighted' => round($row['weighted'][$c->id], 8),
                    ];
                }
            }

            foreach (array_chunk($details, 500) as $chunk) {
                SawResultDetail::insert($chunk);
            }

            return $run;
        });
    }
}