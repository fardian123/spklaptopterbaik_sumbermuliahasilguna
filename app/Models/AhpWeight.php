<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AhpWeight extends Model
{
    public $timestamps = false;

    protected $fillable = ['ahp_calculation_id', 'criterion_id', 'weight', 'rank'];

    protected function casts(): array
    {
        return ['weight' => 'float'];
    }

    public function criterion(): BelongsTo
    {
        return $this->belongsTo(Criterion::class);
    }
}