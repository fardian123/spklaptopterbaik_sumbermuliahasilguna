<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\PriceCategoryRequest;
use App\Models\Alternative;
use App\Models\PriceCategoryMap;
use App\Services\Activity\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PriceCategoryController extends Controller
{
    public function index(): View
    {
        $maps = PriceCategoryMap::ordered()->get();
        $usage = Alternative::selectRaw('price_category, COUNT(*) as total')->groupBy('price_category')->pluck('total', 'price_category');

        $gaps = [];
        $byPrice = $maps->sortBy('min_price')->values();
        for ($i = 1; $i < $byPrice->count(); $i++) {
            $prev = $byPrice[$i - 1];
            $cur = $byPrice[$i];
            if ($prev->max_price === null || $prev->max_price !== $cur->min_price) {
                $gaps[] = sprintf(
                    '%s berakhir di %s, sedangkan %s mulai di Rp %s.',
                    $prev->name,
                    $prev->max_price === null ? 'tanpa batas' : 'Rp '.number_format($prev->max_price, 0, ',', '.'),
                    $cur->name,
                    number_format($cur->min_price, 0, ',', '.'),
                );
            }
        }

        return view('admin.price-categories.index', [
            'maps' => $maps,
            'usage' => $usage,
            'gaps' => $gaps,
            'unreviewed' => $maps->where('is_reviewed', false)->count(),
        ]);
    }

    public function update(PriceCategoryRequest $request, PriceCategoryMap $priceCategory): RedirectResponse
    {
        $max = $request->validated('max_price');

        $priceCategory->update([
            'min_price' => (int) $request->validated('min_price'),
            'max_price' => $max === null ? null : (int) $max,
            'is_reviewed' => $request->boolean('is_reviewed'),
        ]);

        ActivityLogger::record('price_category.updated', 'Kategori harga "'.$priceCategory->name.'" diubah.', [
            'id' => $priceCategory->id,
            'min_price' => $priceCategory->min_price,
            'max_price' => $priceCategory->max_price,
            'is_reviewed' => $priceCategory->is_reviewed,
        ]);

        return redirect()->route('admin.price-categories.index')
            ->with('status', 'Kategori harga "'.$priceCategory->name.'" disimpan.');
    }
}