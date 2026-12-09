<?php

namespace App\Http\Controllers\Admin;

use App\Enums\TargetSegment;
use App\Http\Controllers\Controller;
use App\Http\Requests\AlternativeRequest;
use App\Models\Alternative;
use App\Models\PriceCategoryMap;
use App\Services\Activity\ActivityLogger;
use App\Services\Criteria\AlternativeValueService;
use App\Services\Criteria\CriterionValueMapper;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AlternativeController extends Controller
{
    private const SORTS = ['id', 'vendor', 'product_title', 'price_category', 'stock', 'target_segment', 'ram_gb', 'storage_gb'];

    public function __construct(
        private readonly AlternativeValueService $values,
        private readonly CriterionValueMapper $mapper,
    ) {
    }

    public function index(Request $request): View
    {
        $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'vendor' => ['nullable', 'string', 'max:100'],
            'price_category' => ['nullable', 'string', 'max:100'],
            'segment' => ['nullable', Rule::enum(TargetSegment::class)],
            'status' => ['nullable', 'in:aktif,nonaktif,perlu_ditinjau'],
            'sort' => ['nullable', 'in:' . implode(',', self::SORTS)],
            'dir' => ['nullable', 'in:asc,desc'],
        ]);

        $filters = [
            'q' => trim((string) $request->query('q')),
            'vendor' => (string) $request->query('vendor'),
            'price_category' => (string) $request->query('price_category'),
            'segment' => (string) $request->query('segment'),
            'status' => (string) $request->query('status'),
            'sort' => (string) $request->query('sort', 'id'),
            'dir' => (string) $request->query('dir', 'asc'),
        ];

        $query = Alternative::query()->with('criterionValues');

        if ($filters['q'] !== '') {
            $like = '%' . addcslashes($filters['q'], '%_\\') . '%';
            $query->where(function ($w) use ($like) {
                $w->where('code', 'like', $like)
                    ->orWhere('vendor', 'like', $like)
                    ->orWhere('product_title', 'like', $like)
                    ->orWhere('sku', 'like', $like)
                    ->orWhere('processor', 'like', $like);
            });
        }

        $query
            ->when($filters['vendor'] !== '', fn($q) => $q->where('vendor', $filters['vendor']))
            ->when($filters['price_category'] !== '', fn($q) => $q->where('price_category', $filters['price_category']))
            ->when($filters['segment'] !== '', fn($q) => $q->where('target_segment', $filters['segment']))
            ->when($filters['status'] === 'aktif', fn($q) => $q->where('is_active', true))
            ->when($filters['status'] === 'nonaktif', fn($q) => $q->where('is_active', false))
            ->when($filters['status'] === 'perlu_ditinjau', fn($q) => $q->where('needs_review', true));

        $sort = in_array($filters['sort'], self::SORTS, true) ? $filters['sort'] : 'id';
        $dir = $filters['dir'] === 'desc' ? 'desc' : 'asc';
        $query->orderBy($sort, $dir)->orderBy('id');

        return view('admin.alternatives.index', [
            'alternatives' => $query->paginate(15)->withQueryString(),
            'criteria' => $this->values->activeCriteria(),
            'vendors' => Alternative::query()->select('vendor')->distinct()->orderBy('vendor')->pluck('vendor'),
            'categories' => PriceCategoryMap::ordered()->get(),
            'segments' => TargetSegment::cases(),
            'filters' => array_merge($filters, ['sort' => $sort, 'dir' => $dir]),
            'values' => $this->values,
        ]);
    }

    public function create(): View
    {
        return view('admin.alternatives.form', $this->formData(new Alternative(['is_active' => true, 'stock' => 0])));
    }

    public function store(AlternativeRequest $request): RedirectResponse
    {
        $criteria = $this->values->activeCriteria();

        $alternative = DB::transaction(function () use ($request, $criteria) {
            $alternative = Alternative::create($this->attributesFrom($request));
            $this->values->sync($alternative, $criteria, $this->manualFrom($request, $criteria));

            return $alternative;
        });

        ActivityLogger::record('alternative.created', "Alternatif {$alternative->code} ditambahkan", ['code' => $alternative->code]);

        return redirect()->route('admin.alternatives.show', $alternative)
            ->with('status', "Alternatif {$alternative->code} berhasil ditambahkan.")
            ->with('warning', $this->incompleteWarning($alternative, $criteria));
    }

    public function show(Alternative $alternative): View
    {
        $alternative->load('criterionValues');
        $criteria = $this->values->activeCriteria();

        return view('admin.alternatives.show', [
            'alternative' => $alternative,
            'criteria' => $criteria,
            'stored' => $alternative->criterionValues->keyBy('criterion_id'),
            'complete' => $this->values->isComplete($alternative, $criteria),
        ]);
    }

    public function edit(Alternative $alternative): View
    {
        return view('admin.alternatives.form', $this->formData($alternative));
    }

    public function update(AlternativeRequest $request, Alternative $alternative): RedirectResponse
    {
        $criteria = $this->values->activeCriteria();

        DB::transaction(function () use ($request, $alternative, $criteria) {
            $alternative->update($this->attributesFrom($request));
            $this->values->sync($alternative, $criteria, $this->manualFrom($request, $criteria));
        });

        ActivityLogger::record('alternative.updated', "Alternatif {$alternative->code} diubah", ['code' => $alternative->code]);

        return redirect()->route('admin.alternatives.show', $alternative)
            ->with('status', "Alternatif {$alternative->code} berhasil diperbarui.")
            ->with('warning', $this->incompleteWarning($alternative, $criteria));
    }

    public function destroy(Alternative $alternative): RedirectResponse
    {
        $code = $alternative->code;
        $alternative->delete();

        ActivityLogger::record('alternative.deleted', "Alternatif {$code} dihapus", ['code' => $code]);

        return redirect()->route('admin.alternatives.index')->with('status', "Alternatif {$code} berhasil dihapus.");
    }

    /** Preview nilai kriteria dari atribut yang sedang diketik (belum disimpan). Hanya admin. */
    public function preview(Request $request): JsonResponse
    {
        $data = $request->validate([
            'price_category' => ['nullable', 'string', 'max:100'],
            'processor' => ['nullable', 'string', 'max:100'],
            'ram_gb' => ['nullable', 'numeric', 'min:0'],
            'storage_gb' => ['nullable', 'numeric', 'min:0'],
            'gpu' => ['nullable', 'string', 'max:100'],
            'screen' => ['nullable', 'string', 'max:100'],
        ]);

        $draft = new Alternative($data);

        $values = $this->values->activeCriteria()->map(fn($criterion) => [
            'id' => $criterion->id,
            'code' => $criterion->code,
            'value' => $this->mapper->score($criterion, $draft),
        ])->values();

        return response()->json(['values' => $values]);
    }


    private function formData(Alternative $alternative): array
    {
        $criteria = $this->values->activeCriteria();
        $stored = $alternative->exists
            ? $alternative->criterionValues()->get()->keyBy('criterion_id')
            : collect();

        // Saran isian: teks pemetaan "exact" per atribut (prosesor, GPU, layar).
        $suggestions = [];
        foreach ($criteria as $criterion) {
            if ($criterion->source_attribute->mapKind() !== 'exact') {
                continue;
            }
            $attribute = $criterion->source_attribute->attribute();
            if ($attribute === null || $attribute === 'price_category') {
                continue;
            }
            $texts = $criterion->valueMaps->where('match_type', 'exact')->sortBy('score')->pluck('match_text')->all();
            $suggestions[$attribute] = array_values(array_unique(array_merge($suggestions[$attribute] ?? [], $texts)));
        }

        return [
            'alternative' => $alternative,
            'criteria' => $criteria,
            'stored' => $stored,
            'categories' => PriceCategoryMap::ordered()->get(),
            'segments' => TargetSegment::options(),
            'suggestions' => $suggestions,
        ];
    }
    /** Peringatan bila ada kriteria aktif yang nilainya masih kosong (alternatif belum ikut SAW). */
    private function incompleteWarning(Alternative $alternative, EloquentCollection $criteria): ?string
    {
        $alternative->load('criterionValues');

        $missing = $criteria
            ->filter(fn($criterion) => $alternative->criterionValues
                ->where('criterion_id', $criterion->id)->whereNotNull('value')->isEmpty())
            ->pluck('code')
            ->all();

        if ($missing === []) {
            return null;
        }

        return 'Nilai kriteria ' . implode(', ', $missing) . ' belum terpetakan, sehingga alternatif ini belum ikut '
            . 'perhitungan SAW dan rekomendasi. Tambahkan pemetaan atau isi override manual.';
    }
    private function attributesFrom(AlternativeRequest $request): array
    {
        $data = $request->safe()->except(['manual']);
        $data['stock'] = (int) ($data['stock'] ?? 0);
        $data['is_active'] = $request->boolean('is_active');
        $data['needs_review'] = $request->boolean('needs_review');

        return $data;
    }

    /** @return array<int, float|null> hanya untuk kriteria aktif yang dikirim form. */
    private function manualFrom(AlternativeRequest $request, EloquentCollection $criteria): array
    {
        $posted = (array) $request->input('manual', []);
        $manual = [];

        foreach ($criteria as $criterion) {
            if (array_key_exists($criterion->id, $posted)) {
                $raw = $posted[$criterion->id];
                $manual[$criterion->id] = ($raw === null || $raw === '') ? null : (float) $raw;
            }
        }

        return $manual;
    }
}