<?php

namespace Database\Factories;

use App\Models\FieldTemplate;
use App\Models\Product;
use App\Models\ProductFieldValue;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProductFieldValueFactory extends Factory
{
    protected $model = ProductFieldValue::class;

    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'field_template_id' => FieldTemplate::factory(),
            'value' => [$this->faker->word()],
        ];
    }
}
