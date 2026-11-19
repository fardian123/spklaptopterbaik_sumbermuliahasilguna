<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AhpCalculation extends Model
{
    protected $fillable = [
        'user_id', 'criteria_count', 'criteria', 'matrix', 'steps',
        'lambda_max', 'ci', 'ri', 'cr', 'is_consistent',
    ];

    protected function casts(): array
    {
        return [
            'criteria' => 'array',
            'matrix' => 'array',
            'steps' => 'array',
            'lambda_max' => 'float',
            'ci' => 'float',
            'ri' => 'float',
            'cr' => 'float',
            'is_consistent' => 'boolean',
        ];
    }

    public function weights(): HasMany
    {
        return $this->hasMany(AhpWeight::class)->orderBy('rank')->orderBy('id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return list<int> */
    public function criterionIds(): array
    {
        return array_map(fn ($row) => (int) $row['id'], $this->criteria);
    }
}