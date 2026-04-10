<?php

namespace App\Actions\Products;

use App\FieldType;
use App\Models\FieldTemplate;
use App\Models\Product;
use App\Models\ProductFieldValue;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class UpsertProductAction
{
    public function handle(array $data, ?Product $product = null): Product
    {
        return DB::transaction(function () use ($data, $product): Product {
            $product ??= new Product();

            $product->fill(Arr::only($data, ['product_type_id', 'name', 'slug', 'sku', 'short_description', 'description', 'base_price', 'base_stock', 'status', 'seo_title', 'seo_description']));
            $product->save();

            $this->syncFieldValues($product, $data);
            $this->syncProductSpecificFields($product, $data);
            $this->syncOptionGroupsAndVariations($product, $data);
            $this->syncMedia($product, $data);

            return $product->fresh(['productType', 'media', 'fieldValues.fieldTemplate', 'productFieldTemplates', 'optionGroups.values', 'variations.optionValues.group']);
        });
    }

    private function syncFieldValues(Product $product, array $data): void
    {
        ProductFieldValue::query()
            ->whereBelongsTo($product)
            ->whereHas('fieldTemplate', fn($query) => $query->whereNull('product_id'))
            ->delete();

        $templates = FieldTemplate::query()
            ->whereNull('product_id')
            ->whereIn('id', array_keys($data['field_values'] ?? []))
            ->get()
            ->keyBy('id');

        foreach ($templates as $template) {
            ProductFieldValue::query()->create([
                'product_id' => $product->id,
                'field_template_id' => $template->id,
                'value' => $this->normalizeTemplateValue($template, data_get($data, "field_values.{$template->id}")),
            ]);
        }
    }

    private function syncProductSpecificFields(Product $product, array $data): void
    {
        $existingTemplates = $product->productFieldTemplates()->get()->keyBy('id');
        $keepTemplateIds = [];

        foreach ($data['product_specific_fields'] ?? [] as $fieldData) {
            $template = filled($fieldData['id'] ?? null)
                ? $existingTemplates->get((int) $fieldData['id'])
                : new FieldTemplate();

            $template ??= new FieldTemplate();

            $template->fill([
                'product_id' => $product->id,
                'key' => $fieldData['key'],
                'label' => $fieldData['label'],
                'field_type' => $fieldData['field_type'],
                'options' => $fieldData['options'] ?? [],
                'is_required' => $fieldData['is_required'] ?? false,
                'sort_order' => $fieldData['sort_order'] ?? 0,
                'is_active' => $fieldData['is_active'] ?? true,
                'is_interactive' => $fieldData['is_interactive'] ?? false,
            ]);
            $template->save();

            $keepTemplateIds[] = $template->id;

            ProductFieldValue::query()->updateOrCreate(
                [
                    'product_id' => $product->id,
                    'field_template_id' => $template->id,
                ],
                [
                    'value' => $this->normalizeTemplateValue($template, $fieldData['value'] ?? null),
                ],
            );
        }

        $templatesToDelete = $existingTemplates->keys()->diff($keepTemplateIds)->all();

        if ($templatesToDelete !== []) {
            FieldTemplate::query()->whereIn('id', $templatesToDelete)->delete();
        }
    }

    private function syncOptionGroupsAndVariations(Product $product, array $data): void
    {
        $product->variations()->delete();
        $product->optionGroups()->delete();
        $optionValuesByGroupCode = [];

        foreach ($data['option_groups'] ?? [] as $groupData) {
            $optionGroup = $product->optionGroups()->create([
                'name' => $groupData['name'],
                'code' => $groupData['code'],
                'sort_order' => $groupData['sort_order'] ?? 0,
            ]);

            foreach ($groupData['values'] ?? [] as $valueData) {
                $optionValue = $optionGroup->values()->create([
                    'label' => $valueData['label'],
                    'value' => $valueData['value'],
                    'sort_order' => $valueData['sort_order'] ?? 0,
                ]);

                $optionValuesByGroupCode[$optionGroup->code][$optionValue->value] = $optionValue;
            }
        }

        foreach ($data['variations'] ?? [] as $variationData) {
            $resolvedOptionValues = collect($variationData['combination'] ?? [])
                ->map(fn(array $item) => $optionValuesByGroupCode[$item['group_code']][$item['value']])
                ->values();

            $variation = $product->variations()->create([
                'sku' => $variationData['sku'] ?? null,
                'price' => $variationData['price'],
                'stock' => $variationData['stock'],
                'is_active' => $variationData['is_active'] ?? true,
                'combination_signature' => $this->buildCombinationSignature($resolvedOptionValues),
            ]);

            $variation->optionValues()->sync($resolvedOptionValues->pluck('id')->all());
        }
    }

    private function syncMedia(Product $product, array $data): void
    {
        $disk = config('filesystems.default');

        if (array_key_exists('existing_media', $data)) {
            $mediaRecords = $product->media()->get()->keyBy('id');

            foreach ($data['existing_media'] as $mediaData) {
                $media = $mediaRecords->get((int) $mediaData['id']);

                if ($media === null) {
                    continue;
                }

                if (($mediaData['remove'] ?? false) === true) {
                    Storage::disk($disk)->delete($media->path);
                    $media->delete();

                    continue;
                }

                $media->fill([
                    'alt_text' => $mediaData['alt_text'] ?? null,
                    'sort_order' => $mediaData['sort_order'] ?? 0,
                    'is_primary' => $mediaData['is_primary'] ?? false,
                ]);
                $media->save();
            }
        }

        $sortOrder = (int) ($product->media()->max('sort_order') ?? -1) + 1;

        foreach ($data['images'] ?? [] as $image) {
            if (! $image instanceof UploadedFile) {
                continue;
            }

            $product->media()->create([
                'path' => $image->store("products/{$product->id}", $disk),
                'alt_text' => $product->name,
                'sort_order' => $sortOrder++,
                'is_primary' => false,
            ]);
        }

        $this->ensurePrimaryMedia($product);
    }

    private function ensurePrimaryMedia(Product $product): void
    {
        $mediaItems = $product->media()->get();

        if ($mediaItems->isEmpty()) {
            return;
        }

        $primaryMedia = $mediaItems->firstWhere('is_primary', true) ?? $mediaItems->sortBy('sort_order')->first();

        foreach ($mediaItems as $mediaItem) {
            $shouldBePrimary = $primaryMedia !== null && $mediaItem->is($primaryMedia);

            if ($mediaItem->is_primary !== $shouldBePrimary) {
                $mediaItem->forceFill(['is_primary' => $shouldBePrimary])->saveQuietly();
            }
        }
    }

    private function normalizeTemplateValue(FieldTemplate $template, mixed $value): mixed
    {
        if ($template->field_type === FieldType::Checkbox) {
            return collect(is_array($value) ? $value : [])
                ->map(fn(mixed $item): string => trim((string) $item))
                ->filter()
                ->unique()
                ->values()
                ->all();
        }

        return filled($value) ? [(string) $value] : [];
    }

    private function buildCombinationSignature(Collection $optionValues): string
    {
        return $optionValues
            ->map(
                fn($optionValue): array => [
                    'group_code' => $optionValue->group->code,
                    'value' => $optionValue->value,
                ],
            )
            ->sortBy('group_code')
            ->map(fn(array $item): string => "{$item['group_code']}={$item['value']}")
            ->implode('|');
    }
}
