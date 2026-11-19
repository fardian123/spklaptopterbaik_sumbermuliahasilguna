<?php

namespace App\Http\Controllers\Admin;

use App\Enums\TargetSegment;
use App\Http\Controllers\Controller;
use App\Services\Saw\SawService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Ranking admin: hasil SAW run terbaru (global) beserta peringkat dalam segmen yang dihitung dari skor global. */
class RankingController extends Controller
{
    public function index(Request $request, SawService $saw): View
    {
        $run = $saw->latestRun();
        $segment = $request->query('segment');
        $segment = in_array($segment, TargetSegment::values(), true) ? $segment : null;
        $vendor = trim((string) $request->query('vendor', '')) ?: null;
        $q = trim((string) $request->query('q', '')) ?: null;

        $results = collect();
        $segmentRanks = [];
        $vendors = collect();

        if ($run) {
            $results = $run->results()->get();
            $vendors = $results->pluck('vendor')->unique()->sort()->values();

            foreach ($results->groupBy('target_segment') as $group) {
                $scores = $group->map(fn ($r) => round($r->score, 8))->all();
                foreach ($group as $r) {
                    $segmentRanks[$r->id] = 1 + count(array_filter($scores, fn ($s) => $s > round($r->score, 8)));
                }
            }

            $results = $results
                ->when($segment, fn ($c) => $c->where('target_segment', $segment))
                ->when($vendor, fn ($c) => $c->where('vendor', $vendor))
                ->when($q, fn ($c) => $c->filter(fn ($r) => stripos($r->alternative_code.' '.$r->vendor.' '.$r->product_title, $q) !== false))
                ->values();
        }

        return view('admin.ranking.index', [
            'run' => $run,
            'state' => $run ? $saw->stateOf($run) : null,
            'results' => $results,
            'segmentRanks' => $segmentRanks,
            'segments' => TargetSegment::cases(),
            'vendors' => $vendors,
            'filters' => ['segment' => $segment, 'vendor' => $vendor, 'q' => $q],
        ]);
    }
}