<?php

namespace App\Models;

use App\Enums\TargetSegment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SawResult extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'saw_run_id', 'alternative_id', 'alternative_code', 'vendor', 'product_title',
        'target_segment', 'price_category', 'needs_review', 'rank', 'score',
    ];

    protected function casts(): array
    {
        return ['needs_review' => 'boolean', 'rank' => 'integer', 'score' => 'float'];
    }

    public function run(): BelongsTo
    {
        return $this->belongsTo(SawRun::class, 'saw_run_id');
    }

    public function alternative(): BelongsTo
    {
        return $this->belongsTo(Alternative::class);
    }

    public function details(): HasMany
    {
        return $this->hasMany(SawResultDetail::class);
    }

    public function segment(): ?TargetSegment
    {
        return TargetSegment::tryFrom($this->target_segment);
    }
}