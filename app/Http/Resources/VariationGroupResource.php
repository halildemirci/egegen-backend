<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VariationGroupResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'code' => $this->code,
            'sortOrder' => $this->sort_order,
            'values' => $this->values
                ->map(
                    fn($value): array => [
                        'label' => $value->label,
                        'value' => $value->value,
                        'sortOrder' => $value->sort_order,
                    ],
                )
                ->values()
                ->all(),
        ];
    }
}
