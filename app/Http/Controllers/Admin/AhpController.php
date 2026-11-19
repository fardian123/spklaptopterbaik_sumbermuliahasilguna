<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AhpCalculationRequest;
use App\Models\AhpCalculation;
use App\Models\Criterion;
use App\Services\Activity\ActivityLogger;
use App\Services\Ahp\AhpCalculationService;
use App\Services\Ahp\AhpService;
use App\Services\Ahp\SaatyScale;
use App\Services\Weights\WeightService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AhpController extends Controller
{
    public function index(AhpCalculationService $service): View
    {
        $criteria = Criterion::active()->ordered()->get();

        return view('admin.ahp.index', [
            'criteria' => $criteria,
            'tooMany' => $criteria->count() > AhpService::MAX_CRITERIA,
            'scale' => SaatyScale::values(),
            'legend' => SaatyScale::legend(),
            'prefill' => $service->latestComparisons($criteria),
            'history' => AhpCalculation::with('user:id,name')->latest('id')->limit(10)->get(),
        ]);
    }

    public function calculate(AhpCalculationRequest $request, AhpCalculationService $service): RedirectResponse
    {
        $criteria = Criterion::active()->ordered()->get();
        $calculation = $service->run($criteria, $request->comparisons(), $request->user()->id);

        ActivityLogger::record('ahp.calculated', "AHP #{$calculation->id} dihitung.", [
            'calculation_id' => $calculation->id,
            'cr' => round($calculation->cr, 6),
            'is_consistent' => $calculation->is_consistent,
        ]);

        return redirect()->route('admin.ahp.show', $calculation)
            ->with('status', 'Perhitungan AHP disimpan. Bobot aktif belum berubah.');
    }

    public function show(AhpCalculation $calculation, WeightService $weights): View
    {
        $criteria = Criterion::active()->ordered()->get();

        return view('admin.ahp.show', [
            'calculation' => $calculation->load('weights', 'user:id,name'),
            'blockReason' => $weights->applyBlockReason($calculation, $criteria),
        ]);
    }

    public function apply(Request $request, AhpCalculation $calculation, WeightService $weights): RedirectResponse
    {
        $criteria = Criterion::active()->ordered()->get();

        try {
            $set = $weights->applyAhp($calculation, $criteria, $request->user()->id);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        ActivityLogger::record('weights.ahp_applied', "Bobot AHP #{$calculation->id} diterapkan sebagai bobot aktif.", [
            'calculation_id' => $calculation->id,
            'weight_set_id' => $set->id,
        ]);

        return redirect()->route('admin.weights.index')->with('status', 'Bobot hasil AHP diterapkan sebagai bobot aktif.');
    }
}