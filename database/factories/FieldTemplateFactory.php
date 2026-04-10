<?php

namespace Database\Factories;

use App\FieldType;
use App\Models\FieldTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class FieldTemplateFactory extends Factory
{
    protected $model = FieldTemplate::class;

    public function definition(): array
    {
        $label = $this->faker->unique()->words(2, true);

        return [
            'key' => Str::slug($label, '_'),
            'label' => str($label)->title()->toString(),
            'field_type' => FieldType::Input,
            'options' => [],
            'is_required' => false,
            'sort_order' => 0,
            'is_active' => true,
            'is_interactive' => false,
        ];
    }
}
