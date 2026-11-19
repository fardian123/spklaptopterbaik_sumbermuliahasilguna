<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SawResultDetail extends Model
{
    public $timestamps = false;

    protected $fillable = ['saw_result_id', 'criterion_id', 'value', 'normalized', 'weighted'];

    protected function casts(): array
    {
        return ['value' => 'float', 'normalized' => 'float', 'weighted' => 'float'];
    }
}