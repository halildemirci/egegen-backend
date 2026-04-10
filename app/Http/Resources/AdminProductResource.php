<?php

namespace App\Http\Resources;

use App\Models\ProductFieldValue;
use App\Models\ProductVariation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AdminProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'product_type_id' => $this->product_type_id,
            'name' => $this->name,
            'slug' => $this->slug,
            'sku' => $this->sku,
            'short_description' => $this->short_description,
            'description' => $this->description,
            'base_price' => (float) $this->base_price,
            'base_stock' => $this->base_stock,
            'status' => $this->status->value,
            'seo_title' => $this->seo_title,
            'seo_description' => $this->seo_description,
            'media' => $this->media
                ->map(
                    fn($media): array => [
                        'id' => $media->id,
                        'url' => $media->publicUrl(),
                        'alt_text' => $media->alt_text,
                        'sort_order' => $media->sort_order,
                        'is_primary' => $media->is_primary,
                    ],
                )
                ->values()
                ->all(),
            'fields' => $this->fieldValues
                ->sortBy(fn(ProductFieldValue $fieldValue): int => $fieldValue->fieldTemplate->sort_order)
                ->map(
                    function (ProductFieldValue $fieldValue): array {
                        $template = $fieldValue->fieldTemplate;

                        return [
                            'template_id' => $fieldValue->field_template_id,
                            'scope' => $template->product_id === null ? 'global' : 'product',
                            'key' => $template->key,
                            'label' => $template->label,
                            'type' => $template->field_type->value,
                            'options' => $template->options ?? [],
                            'is_required' => $template->is_required,
                            'is_active' => $template->is_active,
                            'is_interactive' => $template->is_interactive,
                            'value' => $template->field_type === \App\FieldType::Checkbox
                                ? $fieldValue->value
                                : ($fieldValue->value[0] ?? null),
                        ];
                    },
                )
                ->values()
                ->all(),
            'variation_attributes' => $this->optionGroups
                ->map(
                    fn($group): array => [
                        'code' => $group->code,
                        'name' => $group->name,
                        'values' => $group->values
                            ->map(
                                fn($value): array => [
                                    'label' => $value->label,
                                    'value' => $value->value,
                                ],
                            )
                            ->values()
                            ->all(),
                    ],
                )
                ->values()
                ->all(),
            'variations' => $this->variations
                ->map(
                    fn(ProductVariation $variation): array => [
                        'id' => $variation->id,
                        'sku' => $variation->sku,
                        'price' => (float) $variation->price,
                        'stock' => $variation->stock,
                        'is_active' => $variation->is_active,
                        'combination' => $variation->optionValues
                            ->mapWithKeys(
                                fn($optionValue): array => [
                                    $optionValue->group->code => [
                                        'label' => $optionValue->label,
                                        'value' => $optionValue->value,
                                    ],
                                ],
                            )
                            ->all(),
                    ],
                )
                ->values()
                ->all(),
        ];
    }
}
