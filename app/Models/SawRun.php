<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SawRun extends Model
{
    protected $fillable = [
        'user_id', 'weight_set_id', 'data_fingerprint', 'alternatives_count', 'excluded_count', 'criteria', 'excluded',
    ];

    protected function casts(): array
    {
        return [
            'criteria' => 'array',
            'excluded' => 'array',
            'alternatives_count' => 'integer',
            'excluded_count' => 'integer',
        ];
    }

    public function results(): HasMany
    {
        return $this->hasMany(SawResult::class)->orderBy('rank')->orderBy('id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function weightSet(): BelongsTo
    {
        return $this->belongsTo(WeightSet::class);
    }

    /** @return array{0:string,1:string} [label, nada badge] untuk status current|stale|archive */
    public static function stateBadge(string $state): array
    {
        return match ($state) {
            'current' => ['Terbaru', 'success'],
            'stale' => ['Kedaluwarsa', 'warning'],
            default => ['Arsip', 'neutral'],
        };
    }
}