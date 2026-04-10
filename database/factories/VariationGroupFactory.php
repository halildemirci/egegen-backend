<?php

namespace Database\Factories;

use App\Models\VariationGroup;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class VariationGroupFactory extends Factory
{
    protected $model = VariationGroup::class;

    public function definition(): array
    {
        $name = $this->faker->unique()->word();

        return [
            'id' => (string) Str::uuid(),
            'name' => str($name)->title()->toString(),
            'code' => Str::slug($name, '_'),
            'sort_order' => 0,
        ];
    }
}
