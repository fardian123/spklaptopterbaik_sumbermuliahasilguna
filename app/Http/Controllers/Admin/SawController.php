<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SawRun;
use App\Services\Activity\ActivityLogger;
use App\Services\Saw\SawNotReadyException;
use App\Services\Saw\SawService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SawController extends Controller
{
    public function __construct(private readonly SawService $saw)
    {
    }

    public function index(): View
    {
        $prep = $this->saw->prepare();
        $latest = $this->saw->latestRun();

        return view('admin.saw.index', [
            'prep' => $prep,
            'latest' => $latest,
            'state' => $latest ? $this->saw->stateOf($latest, $prep) : null,
            'latestId' => $latest?->id,
            'history' => SawRun::with('user:id,name')->latest('id')->limit(15)->get(),
        ]);
    }

    public function run(Request $request): RedirectResponse
    {
        try {
            $run = $this->saw->calculate($request->user()->id);
        } catch (SawNotReadyException $e) {
            return back()->with('error', 'SAW belum bisa dijalankan. '.$e->getMessage());
        }

        ActivityLogger::record('saw.calculated', "SAW #{$run->id} dihitung untuk {$run->alternatives_count} alternatif.", [
            'run_id' => $run->id,
            'alternatives' => $run->alternatives_count,
            'excluded' => $run->excluded_count,
        ]);

        return redirect()->route('admin.saw.show', $run)->with('status', 'Perhitungan SAW selesai dan disimpan sebagai snapshot.');
    }

    public function show(SawRun $run): View
    {
        return view('admin.saw.show', [
            'run' => $run->load('user:id,name'),
            'results' => $run->results()->with('details')->get(),
            'state' => $this->saw->stateOf($run),
        ]);
    }
}