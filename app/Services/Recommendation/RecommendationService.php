<?php

namespace App\Services\Recommendation;

use App\Enums\TargetSegment;
use App\Http\Resources\PublicLaptopResource;
use App\Models\PriceCategoryMap;
use App\Models\SawResult;
use App\Models\SawResultDetail;
use App\Models\SawRun;
use App\Services\Saw\SawService;
use Illuminate\Support\Collection;

/**
 * Pencarian publik. Hanya membaca hasil perhitungan terbaru yang MASIH VALID (SawService::latestValidRun()).
 * Tidak pernah menghitung ulang, tidak memperluas filter, dan tidak mengganti keperluan secara diam-diam.
 */
class RecommendationService
{
    public const LABEL_PRIMARY = 'Rekomendasi Utama';
    public const LABEL_ALTERNATIVE = 'Alternatif Sesuai Kebutuhan';

    public function __construct(private readonly SawService $saw)
    {
    }

    /**
     * @return array{available:bool,items:list<array>,total:int,shown:int,segment_total:int,suggestions:list<array>,segment_label:string,price_text:string}
     */
    public function search(?int $min, ?int $max, TargetSegment $segment): array
    {
        $result = [
            'available' => false,
            'items' => [],
            'total' => 0,
            'shown' => 0,
            'segment_total' => 0,
            'suggestions' => [],
            'segment_label' => $segment->label(),
            'price_text' => $this->describePrice($min, $max),
        ];

        $run = $this->saw->latestValidRun();
        if ($run === null) {
            return $result;
        }

        $maps = PriceCategoryMap::ordered()->get();

        $query = SawResult::query()
            ->where('saw_run_id', $run->id)
            ->where('target_segment', $segment->value)
            ->whereNotNull('alternative_id');
        if (config('retrotech.public.hide_needs_review', false)) {
            $query->where('needs_review', false);
        }

        $inSegment = $query->with('alternative')->get()
            ->filter(fn (SawResult $r) => $r->alternative !== null && $r->alternative->is_active);

        $filtered = $inSegment;
        if ($min !== null || $max !== null) {
            $names = $this->matchingCategories($maps, $min, $max)->pluck('category')->all();
            $filtered = $inSegment->filter(fn (SawResult $r) => in_array($r->price_category, $names, true));
        }

        // Urutan: skor global menurun (dibulatkan 8 desimal), lalu kode natural. Skor tidak pernah dikirim ke tampilan.
        $sorted = $filtered
            ->sort(fn (SawResult $a, SawResult $b) => (round($b->score, 8) <=> round($a->score, 8)) ?: strnatcmp($a->alternative_code, $b->alternative_code))
            ->values();

        $limit = max(1, (int) config('retrotech.public.max_results', 6));
        $page = $sorted->take($limit);

        $result['available'] = true;
        $result['total'] = $sorted->count();
        $result['shown'] = $page->count();
        $result['segment_total'] = $inSegment->count();
        $result['items'] = $this->present($run, $page, $sorted->first()?->score, $maps);

        if ($sorted->isEmpty()) {
            $result['suggestions'] = $this->suggestions($inSegment, $maps, $segment);
        }

        return $result;
    }

    /**
     * Kategori yang beririsan dengan rentang pengguna [min, max] (inklusif).
     * Interval kategori adalah [min_price, max_price): batas bawah inklusif, batas atas eksklusif, max null = tanpa batas.
     */
    public function matchingCategories(Collection $maps, ?int $min, ?int $max): Collection
    {
        return $maps->filter(function (PriceCategoryMap $m) use ($min, $max) {
            $aboveMin = $min === null || $m->max_price === null || $m->max_price > $min;
            $belowMax = $max === null || $m->min_price <= $max;

            return $aboveMin && $belowMax;
        })->values();
    }

    public function describePrice(?int $min, ?int $max): string
    {
        return match (true) {
            $min !== null && $max !== null => $this->rupiah($min).' – '.$this->rupiah($max),
            $min !== null => 'Mulai '.$this->rupiah($min),
            $max !== null => 'Hingga '.$this->rupiah($max),
            default => 'Semua rentang harga',
        };
    }

    public function rangeLabel(PriceCategoryMap $map): string
    {
        $fmt = fn (int $v) => 'Rp '.rtrim(rtrim(number_format($v / 1_000_000, 1, ',', '.'), '0'), ',').' jt';

        return match (true) {
            $map->max_price === null => 'di atas '.$fmt($map->min_price),
            $map->min_price <= 0 => 'kurang dari '.$fmt($map->max_price),
            default => $fmt($map->min_price).' – '.$fmt($map->max_price),
        };
    }

    private function rupiah(int $value): string
    {
        return 'Rp '.number_format($value, 0, ',', '.');
    }

    /** @return list<array> */
    private function present(SawRun $run, Collection $page, ?float $topScore, Collection $maps): array
    {
        if ($page->isEmpty()) {
            return [];
        }

        $criteria = is_string($run->criteria) ? json_decode($run->criteria, true) : $run->criteria;
        $names = collect($criteria ?? [])->pluck('name', 'id');
        $details = SawResultDetail::whereIn('saw_result_id', $page->pluck('id'))->get()->groupBy('saw_result_id');
        $byCategory = $maps->keyBy('category');
        $threshold = (float) config('retrotech.public.reason_threshold', 0.75);
        $top = round((float) $topScore, 8);

        $items = [];
        foreach ($page as $result) {
            $primary = abs(round($result->score, 8) - $top) < 1e-9;
            $map = $byCategory->get($result->price_category);

            $strong = ($details->get($result->id) ?? collect())
                ->filter(fn ($d) => (float) $d->normalized >= $threshold)
                ->sort(fn ($a, $b) => ((float) $b->normalized <=> (float) $a->normalized) ?: ($a->criterion_id <=> $b->criterion_id))
                ->take(2)
                ->map(fn ($d) => $names->get($d->criterion_id))
                ->filter()
                ->values()
                ->all();

            $reason = match (count($strong)) {
                0 => 'Sesuai dengan rentang harga dan keperluan yang Anda pilih.',
                1 => 'Unggul pada '.$strong[0].'.',
                default => 'Unggul pada '.$strong[0].' dan '.$strong[1].'.',
            };

            $items[] = (new PublicLaptopResource(
                $result->alternative,
                $primary ? self::LABEL_PRIMARY : self::LABEL_ALTERNATIVE,
                $primary,
                $reason,
                $map?->name ?? $result->price_category,
                $map ? $this->rangeLabel($map) : '',
            ))->toArray();
        }

        return $items;
    }

    /**
     * Saran untuk hasil kosong, dihitung dari data: kategori harga yang SEBENARNYA tersedia untuk keperluan ini.
     * Hanya tautan; pengguna sendiri yang memutuskan mengganti filter.
     *
     * @return list<array{name:string,range:string,count:int,params:array<string,string>}>
     */
    private function suggestions(Collection $inSegment, Collection $maps, TargetSegment $segment): array
    {
        $counts = $inSegment->countBy('price_category');
        $out = [];

        foreach ($maps as $map) {
            $count = (int) ($counts[$map->category] ?? 0);
            if ($count === 0) {
                continue;
            }

            $params = ['keperluan' => $segment->value];
            if ($map->min_price > 0) {
                $params['min'] = number_format($map->min_price, 0, ',', '.');
            }
            if ($map->max_price !== null) {
                // Batas atas kategori bersifat eksklusif, jadi tautan memakai satu Rupiah di bawahnya.
                $params['max'] = number_format($map->max_price - 1, 0, ',', '.');
            }

            $out[] = ['name' => $map->name, 'range' => $this->rangeLabel($map), 'count' => $count, 'params' => $params];
        }

        return $out;
    }
}