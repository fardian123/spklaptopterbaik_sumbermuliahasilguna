<?php

namespace App\Models;

use App\Enums\TargetSegment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Alternative extends Model
{
    use HasFactory;

    protected $fillable = [
        'code', 'vendor', 'product_title', 'sku', 'processor', 'ram_gb', 'storage_gb',
        'gpu', 'screen', 'price_category', 'actual_price', 'stock', 'target_segment',
        'is_active', 'needs_review', 'review_note',
    ];

    /** Pertahanan berlapis: SKU dan catatan internal tidak ikut saat model diserialisasi. */
    protected $hidden = ['sku', 'needs_review', 'review_note'];

    protected function casts(): array
    {
        return [
            'ram_gb' => 'integer',
            'storage_gb' => 'integer',
            'actual_price' => 'integer',
            'stock' => 'integer',
            'target_segment' => TargetSegment::class,
            'is_active' => 'boolean',
            'needs_review' => 'boolean',
        ];
    }

    public function criterionValues(): HasMany
    {
        return $this->hasMany(AlternativeCriterionValue::class);
    }

    public function priceCategoryMap(): BelongsTo
    {
        return $this->belongsTo(PriceCategoryMap::class, 'price_category', 'category');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function getRamLabelAttribute(): string
    {
        return $this->ram_gb.' GB';
    }

    public function getStorageLabelAttribute(): string
    {
        $gb = (int) $this->storage_gb;

        return ($gb >= 1024 && $gb % 1024 === 0) ? ($gb / 1024).' TB' : $gb.' GB';
    }

    public function getStockLabelAttribute(): string
    {
        $stock = (int) $this->stock;

        return $stock > 0 ? $stock.' unit' : 'Stok habis';
    }
}