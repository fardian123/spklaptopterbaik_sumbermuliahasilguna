<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\CriterionValueMapRequest;
use App\Models\Alternative;
use App\Models\Criterion;
use App\Models\CriterionValueMap;
use App\Services\Activity\ActivityLogger;
use App\Services\Criteria\AlternativeValueService;
use App\Services\Criteria\CriterionValueMapper;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CriterionValueMapController extends Controller
{
    public function __construct(
        private readonly AlternativeValueService $values,
        private readonly CriterionValueMapper $mapper,
    ) {
    }

    public function index(Criterion $criterion): View
    {
        $criterion->load('valueMaps');
        $kind = $criterion->source_attribute->mapKind();
        $attribute = $criterion->source_attribute->attribute();

        // Nilai yang ada di data alternatif tetapi belum punya pemetaan: bahan audit bagi admin.
        $unmapped = collect();
        if ($kind !== null && $attribute !== null) {
            $unmapped = Alternative::query()->select($attribute)->distinct()->pluck($attribute)
                ->filter(fn ($raw) => $this->mapper->scoreForRaw($criterion, $raw) === null)
                ->values();
        }

        return view('admin.criteria.maps', [
            'criterion' => $criterion,
            'kind' => $kind,
            'maps' => $criterion->valueMaps,
            'unmapped' => $unmapped,
        ]);
    }

    public function store(CriterionValueMapRequest $request, Criterion $criterion): RedirectResponse
    {
        $kind = $criterion->source_attribute->mapKind();
        $data = $request->validated();

        $criterion->valueMaps()->create([
            'match_type' => $kind,
            'match_text' => $kind === 'exact' ? $data['match_text'] : null,
            'match_number' => $kind === 'min' ? $data['match_number'] : null,
            'score' => $data['score'],
            'note' => $data['note'] ?? null,
        ]);

        return $this->finish($criterion, 'Pemetaan ditambahkan');
    }

    public function update(CriterionValueMapRequest $request, Criterion $criterion, CriterionValueMap $map): RedirectResponse
    {
        abort_unless($map->criterion_id === $criterion->id, 404);

        $kind = $criterion->source_attribute->mapKind();
        $data = $request->validated();

        $map->update([
            'match_text' => $kind === 'exact' ? $data['match_text'] : null,
            'match_number' => $kind === 'min' ? $data['match_number'] : null,
            'score' => $data['score'],
            'note' => $data['note'] ?? null,
        ]);

        return $this->finish($criterion, 'Pemetaan diperbarui');
    }

    public function destroy(Criterion $criterion, CriterionValueMap $map): RedirectResponse
    {
        abort_unless($map->criterion_id === $criterion->id, 404);

        $map->delete();

        return $this->finish($criterion, 'Pemetaan dihapus');
    }

    /** Hitung ulang nilai semua alternatif untuk kriteria ini lalu catat perubahannya. */
    private function finish(Criterion $criterion, string $message): RedirectResponse
    {
        $this->values->syncCriterion($criterion);

        ActivityLogger::record('criterion.maps_changed', "{$message} pada kriteria {$criterion->code}");

        return redirect()->route('admin.criteria.maps.index', $criterion)
            ->with('status', "{$message}. Nilai alternatif sudah dihitung ulang.");
    }
}