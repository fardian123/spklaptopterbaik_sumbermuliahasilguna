<?php

namespace Database\Factories;

use App\Enums\TargetSegment;
use App\Models\Alternative;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Alternative>
 */
class AlternativeFactory extends Factory
{
    protected $model = Alternative::class;

    public function definition(): array
    {
        return [
            'code' => 'T'.fake()->unique()->numberBetween(1000, 999999),
            'vendor' => fake()->randomElement(['ACER', 'ASUS', 'LENOVO']),
            'product_title' => strtoupper(fake()->bothify('NB ??? ###-####')),
            'sku' => fake()->unique()->numerify('##-######'),
            'processor' => 'Core i5 / R5 / Ultra 5',
            'ram_gb' => 16,
            'storage_gb' => 512,
            'gpu' => 'Integrated Intel / AMD',
            'screen' => '14.0" WUXGA / IPS',
            'price_category' => 'Sedang (Rp 8 Jt - Rp 12 Jt)',
            'actual_price' => null,
            'stock' => fake()->numberBetween(1, 20),
            'target_segment' => TargetSegment::Office,
            'is_active' => true,
            'needs_review' => false,
        ];
    }
}