<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CriterionValueMap extends Model
{
    protected $fillable = ['criterion_id', 'match_type', 'match_text', 'match_number', 'score', 'note'];

    protected function casts(): array
    {
        return [
            'match_number' => 'float',
            'score' => 'float',
        ];
    }

    public function criterion(): BelongsTo
    {
        return $this->belongsTo(Criterion::class);
    }
}