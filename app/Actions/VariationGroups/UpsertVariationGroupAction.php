<?php

namespace App\Actions\VariationGroups;

use App\Models\VariationGroup;
use Illuminate\Support\Facades\DB;

class UpsertVariationGroupAction
{
    public function handle(array $data, ?VariationGroup $variationGroup = null): VariationGroup
    {
        return DB::transaction(function () use ($data, $variationGroup): VariationGroup {
            $variationGroup ??= new VariationGroup();

            $variationGroup->fill([
                'name' => $data['name'],
                'code' => $data['code'],
                'sort_order' => $data['sort_order'] ?? 0,
            ]);
            $variationGroup->save();

            $variationGroup->values()->delete();

            foreach ($data['values'] as $valueData) {
                $variationGroup->values()->create($valueData);
            }

            return $variationGroup->fresh('values');
        });
    }
}
