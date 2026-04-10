<?php

namespace Database\Factories;

use App\Models\ProductMedia;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
class ProductMediaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'path' => 'products/sample-' . fake()->unique()->numberBetween(1, 999) . '.jpg',
            'alt_text' => fake()->sentence(3),
            'sort_order' => 0,
            'is_primary' => false,
        ];
    }
}
