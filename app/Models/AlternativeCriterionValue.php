<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AlternativeCriterionValue extends Model
{
    protected $table = 'alternative_criteria_values';

    protected $fillable = ['alternative_id', 'criterion_id', 'value', 'source'];

    protected function casts(): array
    {
        return ['value' => 'float'];
    }

    public function alternative(): BelongsTo
    {
        return $this->belongsTo(Alternative::class);
    }

    public function criterion(): BelongsTo
    {
        return $this->belongsTo(Criterion::class);
    }
}