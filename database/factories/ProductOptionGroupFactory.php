<?php

namespace Database\Factories;

use App\Models\ProductOptionGroup;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
class ProductOptionGroupFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()
            ->unique()
            ->randomElement(['Size', 'Color', 'Material', 'Style']);

        return [
            'product_id' => Product::factory(),
            'name' => $name,
            'code' => Str::slug($name, '_'),
            'sort_order' => 0,
        ];
    }
}
