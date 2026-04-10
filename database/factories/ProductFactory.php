<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductType;
use App\ProductStatus;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
class ProductFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->words(3, true);

        return [
            'product_type_id' => ProductType::factory(),
            'name' => ucfirst($name),
            'slug' => Str::slug($name) . '-' . fake()->unique()->numberBetween(100, 999),
            'sku' => strtoupper(fake()->unique()->bothify('PRD-###??')),
            'short_description' => fake()->sentence(),
            'description' => fake()->paragraphs(3, true),
            'base_price' => fake()->randomFloat(2, 10, 500),
            'base_stock' => fake()->numberBetween(0, 100),
            'status' => ProductStatus::Active,
            'seo_title' => ucfirst($name),
            'seo_description' => fake()->sentence(10),
        ];
    }
}
