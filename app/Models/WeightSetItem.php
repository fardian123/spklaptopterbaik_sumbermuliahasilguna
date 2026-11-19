<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WeightSetItem extends Model
{
    public $timestamps = false;

    protected $fillable = ['weight_set_id', 'criterion_id', 'weight'];

    protected function casts(): array
    {
        return ['weight' => 'float'];
    }

    public function criterion(): BelongsTo
    {
        return $this->belongsTo(Criterion::class);
    }
}