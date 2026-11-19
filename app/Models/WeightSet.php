<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WeightSet extends Model
{
    public const SOURCE_MANUAL = 'manual';
    public const SOURCE_AHP = 'ahp';

    protected $fillable = ['source', 'ahp_calculation_id', 'note', 'is_active', 'user_id'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function items(): HasMany
    {
        return $this->hasMany(WeightSetItem::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function ahpCalculation(): BelongsTo
    {
        return $this->belongsTo(AhpCalculation::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function getSourceLabelAttribute(): string
    {
        return $this->source === self::SOURCE_AHP ? 'Hasil AHP' : 'Manual';
    }
}