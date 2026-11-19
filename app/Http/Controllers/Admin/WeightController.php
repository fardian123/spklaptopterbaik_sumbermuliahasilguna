<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ManualWeightRequest;
use App\Http\Requests\NormalizeWeightsRequest;
use App\Models\Criterion;
use App\Models\WeightSet;
use App\Services\Activity\ActivityLogger;
use App\Services\Weights\WeightService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class WeightController extends Controller
{
    public function __construct(private readonly WeightService $weights)
    {
    }

    public function index(): View
    {
        $criteria = Criterion::active()->ordered()->get();
        $status = $this->weights->status($criteria);

        $prefill = [];
        if ($status['matches']) {
            foreach ($status['set']->items as $item) {
                $prefill[$item->criterion_id] = WeightService::format($item->weight);
            }
        }

        return view('admin.weights.index', [
            'criteria' => $criteria,
            'status' => $status,
            'prefill' => $prefill,
            'history' => WeightSet::with('user:id,name')->withCount('items')->latest('id')->limit(15)->get(),
        ]);
    }

    public function storeManual(ManualWeightRequest $request): RedirectResponse
    {
        $weights = $request->weightsById();
        $set = $this->weights->saveManual($weights, $request->validated('note'), $request->user()->id);

        ActivityLogger::record('weights.manual_saved', 'Bobot manual disimpan dan diaktifkan.', [
            'weight_set_id' => $set->id,
            'weights' => $weights,
        ]);

        return redirect()->route('admin.weights.index')->with('status', 'Bobot manual disimpan dan diaktifkan.');
    }

    /** Hanya mengisi ulang form dengan bobot ternormalisasi. Tidak ada yang disimpan. */
    public function normalize(NormalizeWeightsRequest $request): RedirectResponse
    {
        $normalized = array_map(
            fn ($w) => WeightService::format($w),
            $this->weights->normalize($request->weightsById())
        );

        return redirect()->route('admin.weights.index')
            ->withInput(['weights' => $normalized, 'note' => $request->input('note')])
            ->with('status', 'Bobot sudah dinormalisasi di form. Periksa lalu klik "Simpan & aktifkan" bila sudah sesuai.');
    }
}