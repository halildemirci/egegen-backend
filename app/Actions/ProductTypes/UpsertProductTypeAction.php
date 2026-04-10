<?php

namespace App\Actions\ProductTypes;

use App\Models\ProductType;

class UpsertProductTypeAction
{
    public function handle(array $data, ?ProductType $productType = null): ProductType
    {
        $productType ??= new ProductType();

        $productType->fill([
            'name' => $data['name'],
            'slug' => $data['slug'],
            'description' => $data['description'] ?? null,
            'is_active' => $data['is_active'] ?? false,
        ]);

        $productType->save();

        return $productType;
    }
}
