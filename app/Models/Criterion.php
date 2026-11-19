<?php

namespace App\Models;

use App\Enums\CriterionSource;
use App\Enums\CriterionType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Criterion extends Model
{
    protected $table = 'criteria';

    protected $fillable = ['code', 'name', 'type', 'source_attribute', 'description', 'is_active', 'sort_order'];

    /** Tabel riwayat yang merujuk kriteria; bila berisi data, kriteria tidak boleh dihapus. */
    private const HISTORY_TABLES = ['ahp_weights', 'weight_set_items', 'saw_result_details'];

    protected function casts(): array
    {
        return [
            'type' => CriterionType::class,
            'source_attribute' => CriterionSource::class,
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function valueMaps(): HasMany
    {
        return $this->hasMany(CriterionValueMap::class)->orderBy('match_number')->orderBy('score')->orderBy('id');
    }

    public function values(): HasMany
    {
        return $this->hasMany(AlternativeCriterionValue::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    /** False bila kriteria sudah dipakai riwayat AHP/bobot/SAW (tabelnya baru ada di fase berikutnya). */
    public function canBeDeleted(): bool
    {
        foreach (self::HISTORY_TABLES as $table) {
            if (Schema::hasTable($table) && DB::table($table)->where('criterion_id', $this->id)->exists()) {
                return false;
            }
        }

        return true;
    }
}