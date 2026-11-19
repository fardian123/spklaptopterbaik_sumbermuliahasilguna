<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CriterionSource;
use App\Enums\CriterionType;
use App\Http\Controllers\Controller;
use App\Http\Requests\CriterionRequest;
use App\Models\Criterion;
use App\Services\Activity\ActivityLogger;
use App\Services\Criteria\AlternativeValueService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CriterionController extends Controller
{
    public function __construct(private readonly AlternativeValueService $values)
    {
    }

    public function index(): View
    {
        return view('admin.criteria.index', [
            'criteria' => Criterion::ordered()->withCount('valueMaps')->get(),
        ]);
    }

    public function create(): View
    {
        $criterion = new Criterion([
            'type' => CriterionType::Benefit->value,
            'is_active' => true,
            'sort_order' => (Criterion::max('sort_order') ?? 0) + 1,
        ]);

        return view('admin.criteria.form', $this->formData($criterion));
    }

    public function store(CriterionRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active');
        $data['sort_order'] ??= (Criterion::max('sort_order') ?? 0) + 1;

        $criterion = DB::transaction(function () use ($data) {
            $criterion = Criterion::create($data);
            $this->values->syncCriterion($criterion);

            return $criterion;
        });

        ActivityLogger::record('criterion.created', "Kriteria {$criterion->code} ditambahkan", $criterion->only(['code', 'name', 'type', 'source_attribute']));

        return redirect()->route('admin.criteria.index')->with('status', "Kriteria {$criterion->code} berhasil ditambahkan.");
    }

    public function edit(Criterion $criterion): View
    {
        return view('admin.criteria.form', $this->formData($criterion));
    }

    public function update(CriterionRequest $request, Criterion $criterion): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active');
        $data['sort_order'] ??= $criterion->sort_order;

        DB::transaction(function () use ($criterion, $data, $request) {
            $criterion->fill($data);

            $changes = [];
            foreach ($criterion->getDirty() as $field => $new) {
                $changes[$field] = ['old' => $criterion->getRawOriginal($field), 'new' => $new];
            }
            $sourceChanged = $criterion->isDirty('source_attribute');

            $criterion->save();

            if ($sourceChanged) {
                $this->values->syncCriterion($criterion);
            }

            if ($changes) {
                ActivityLogger::record('criterion.updated', "Kriteria {$criterion->code} diubah", ['changes' => $changes]);
            }
        });

        return redirect()->route('admin.criteria.index')->with('status', "Kriteria {$criterion->code} berhasil diperbarui.");
    }

    public function toggle(Criterion $criterion): RedirectResponse
    {
        $criterion->update(['is_active' => ! $criterion->is_active]);

        ActivityLogger::record('criterion.toggled', "Kriteria {$criterion->code} ".($criterion->is_active ? 'diaktifkan' : 'dinonaktifkan'));

        return back()->with('status', "Kriteria {$criterion->code} sekarang ".($criterion->is_active ? 'aktif' : 'nonaktif').'.');
    }

    public function destroy(Criterion $criterion): RedirectResponse
    {
        if (! $criterion->canBeDeleted()) {
            return back()->with('error', "Kriteria {$criterion->code} sudah dipakai di riwayat perhitungan, jadi tidak bisa dihapus. Nonaktifkan saja.");
        }

        $code = $criterion->code;
        $meta = $criterion->only(['code', 'name', 'type', 'source_attribute']);
        $criterion->delete();

        ActivityLogger::record('criterion.deleted', "Kriteria {$code} dihapus", $meta);

        return redirect()->route('admin.criteria.index')->with('status', "Kriteria {$code} berhasil dihapus.");
    }

    private function formData(Criterion $criterion): array
    {
        return [
            'criterion' => $criterion,
            'types' => CriterionType::cases(),
            'sources' => CriterionSource::cases(),
        ];
    }
}