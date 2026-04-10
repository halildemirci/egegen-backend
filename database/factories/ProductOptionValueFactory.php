<?php

namespace Database\Factories;

use App\Models\ProductOptionValue;
use App\Models\ProductOptionGroup;
use Illuminate\Database\Eloquent\Factories\Factory;
class ProductOptionValueFactory extends Factory
{
    public function definition(): array
    {
        $label = fake()->unique()->word();

        return [
            'product_option_group_id' => ProductOptionGroup::factory(),
            'label' => ucfirst($label),
            'value' => str()->slug($label, '_'),
            'sort_order' => 0,
        ];
    }
}
