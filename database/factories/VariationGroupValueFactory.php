<?php

namespace Database\Factories;

use App\Models\VariationGroup;
use App\Models\VariationGroupValue;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class VariationGroupValueFactory extends Factory
{
    protected $model = VariationGroupValue::class;

    public function definition(): array
    {
        $label = $this->faker->unique()->word();

        return [
            'id' => (string) Str::uuid(),
            'group_id' => VariationGroup::factory(),
            'label' => str($label)->title()->toString(),
            'value' => Str::slug($label, '_'),
            'sort_order' => 0,
        ];
    }
}
