<?php

namespace Database\Factories;

use App\Models\ProductVariation;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
class ProductVariationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'sku' => strtoupper(fake()->unique()->bothify('VAR-###??')),
            'price' => fake()->randomFloat(2, 10, 500),
            'stock' => fake()->numberBetween(0, 50),
            'is_active' => true,
            'combination_signature' => fake()->unique()->sha1(),
        ];
    }
}
