<?php

namespace App\Http\Requests\Admin;

use App\FieldType;
use App\Models\FieldTemplate;
use App\Models\Product;
use App\ProductStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpsertProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $productSpecificFields = collect((array) $this->input('product_specific_fields', []))
            ->filter(fn(mixed $field): bool => is_array($field) && (filled($field['label'] ?? null) || filled($field['key'] ?? null)))
            ->map(function (array $field, int $index): array {
                $fieldType = $field['field_type'] ?? FieldType::Input->value;

                return [
                    'id' => filled($field['id'] ?? null) ? (int) $field['id'] : null,
                    'key' => (string) ($field['key'] ?? ''),
                    'label' => (string) ($field['label'] ?? ''),
                    'field_type' => $fieldType,
                    'options' => $this->normalizeOptions($field['options'] ?? ($field['options_text'] ?? null)),
                    'is_required' => filter_var($field['is_required'] ?? false, FILTER_VALIDATE_BOOL),
                    'is_active' => array_key_exists('is_active', $field) ? filter_var($field['is_active'] ?? true, FILTER_VALIDATE_BOOL) : true,
                    'is_interactive' => filter_var($field['is_interactive'] ?? false, FILTER_VALIDATE_BOOL),
                    'sort_order' => isset($field['sort_order']) ? (int) $field['sort_order'] : $index,
                    'value' => $this->normalizeFieldValue($fieldType, $field['value'] ?? null),
                ];
            })
            ->values()
            ->all();

        $optionGroups = collect((array) $this->input('option_groups', []))
            ->filter(fn(mixed $group): bool => is_array($group) && (filled($group['name'] ?? null) || filled($group['code'] ?? null)))
            ->map(function (array $group, int $index): array {
                $values = collect((array) ($group['values'] ?? []))
                    ->filter(fn(mixed $value): bool => is_array($value) || filled($value))
                    ->map(function (mixed $value, int $valueIndex): array {
                        if (is_array($value)) {
                            $label = (string) ($value['label'] ?? '');
                            $optionValue = (string) ($value['value'] ?? Str::slug($label, '_'));

                            return [
                                'label' => $label,
                                'value' => $optionValue,
                                'sort_order' => isset($value['sort_order']) ? (int) $value['sort_order'] : $valueIndex,
                            ];
                        }

                        $label = (string) $value;

                        return [
                            'label' => $label,
                            'value' => Str::slug($label, '_'),
                            'sort_order' => $valueIndex,
                        ];
                    })
                    ->filter(fn(array $value): bool => filled($value['label']) && filled($value['value']))
                    ->values()
                    ->all();

                return [
                    'name' => (string) ($group['name'] ?? ''),
                    'code' => (string) ($group['code'] ?? ''),
                    'sort_order' => isset($group['sort_order']) ? (int) $group['sort_order'] : $index,
                    'values' => $values,
                ];
            })
            ->values()
            ->all();

        $variations = collect((array) $this->input('variations', []))
            ->filter(fn(mixed $variation): bool => is_array($variation) && (filled($variation['sku'] ?? null) || filled($variation['price'] ?? null) || filled($variation['stock'] ?? null) || filled($variation['combination'] ?? null)))
            ->map(function (array $variation): array {
                $combination = collect((array) ($variation['combination'] ?? []))
                    ->filter(fn(mixed $item): bool => is_array($item) && (filled($item['group_code'] ?? null) || filled($item['value'] ?? null)))
                    ->map(
                        fn(array $item): array => [
                            'group_code' => (string) ($item['group_code'] ?? ''),
                            'value' => (string) ($item['value'] ?? ''),
                        ],
                    )
                    ->values()
                    ->all();

                return [
                    'sku' => filled($variation['sku'] ?? null) ? (string) $variation['sku'] : null,
                    'price' => $variation['price'] ?? null,
                    'stock' => $variation['stock'] ?? null,
                    'is_active' => array_key_exists('is_active', $variation) ? filter_var($variation['is_active'] ?? true, FILTER_VALIDATE_BOOL) : true,
                    'combination' => $combination,
                ];
            })
            ->values()
            ->all();

        $existingMedia = collect((array) $this->input('existing_media', []))
            ->filter(fn(mixed $media): bool => is_array($media) && filled($media['id'] ?? null))
            ->map(
                fn(array $media): array => [
                    'id' => (int) $media['id'],
                    'alt_text' => $media['alt_text'] ?? null,
                    'sort_order' => isset($media['sort_order']) ? (int) $media['sort_order'] : 0,
                    'is_primary' => filter_var($media['is_primary'] ?? false, FILTER_VALIDATE_BOOL),
                    'remove' => filter_var($media['remove'] ?? false, FILTER_VALIDATE_BOOL),
                ],
            )
            ->values()
            ->all();

        $slug = is_string($this->input('name')) && ! filled($this->input('slug')) ? Str::slug($this->string('name')->toString()) : $this->input('slug');

        $this->merge([
            'slug' => $slug,
            'status' => $this->input('status', ProductStatus::Draft->value),
            'field_values' => (array) $this->input('field_values', []),
            'product_specific_fields' => $productSpecificFields,
            'option_groups' => $optionGroups,
            'variations' => $variations,
            'existing_media' => $existingMedia,
        ]);
    }

    public function rules(): array
    {
        $product = $this->product();

        return [
            'product_type_id' => ['nullable', 'integer', Rule::exists('product_types', 'id')],
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', Rule::unique('products', 'slug')->ignore($product?->id)],
            'sku' => ['nullable', 'string', 'max:255', Rule::unique('products', 'sku')->ignore($product?->id)],
            'short_description' => ['nullable', 'string'],
            'description' => ['nullable', 'string'],
            'base_price' => ['required', 'numeric', 'min:0'],
            'base_stock' => ['required', 'integer', 'min:0'],
            'status' => ['required', Rule::enum(ProductStatus::class)],
            'seo_title' => ['nullable', 'string', 'max:255'],
            'seo_description' => ['nullable', 'string'],
            'images' => ['nullable', 'array'],
            'images.*' => ['file', 'image', 'max:5120'],
            'field_values' => ['nullable', 'array'],
            'product_specific_fields' => ['nullable', 'array'],
            'product_specific_fields.*.id' => ['nullable', 'integer'],
            'product_specific_fields.*.key' => ['required', 'string', 'max:64', 'alpha_dash'],
            'product_specific_fields.*.label' => ['required', 'string', 'max:255'],
            'product_specific_fields.*.field_type' => ['required', Rule::enum(FieldType::class)],
            'product_specific_fields.*.options' => ['nullable', 'array'],
            'product_specific_fields.*.options.*' => ['string', 'max:255'],
            'product_specific_fields.*.is_required' => ['nullable', 'boolean'],
            'product_specific_fields.*.is_active' => ['nullable', 'boolean'],
            'product_specific_fields.*.is_interactive' => ['nullable', 'boolean'],
            'product_specific_fields.*.sort_order' => ['nullable', 'integer', 'min:0'],
            'product_specific_fields.*.value' => ['nullable'],
            'option_groups' => ['nullable', 'array'],
            'option_groups.*.name' => ['required', 'string', 'max:255'],
            'option_groups.*.code' => ['required', 'string', 'max:64', 'alpha_dash'],
            'option_groups.*.sort_order' => ['nullable', 'integer', 'min:0'],
            'option_groups.*.values' => ['required', 'array', 'min:1'],
            'option_groups.*.values.*.label' => ['required', 'string', 'max:255'],
            'option_groups.*.values.*.value' => ['required', 'string', 'max:64', 'alpha_dash'],
            'option_groups.*.values.*.sort_order' => ['nullable', 'integer', 'min:0'],
            'variations' => ['nullable', 'array'],
            'variations.*.sku' => ['nullable', 'string', 'max:255'],
            'variations.*.price' => ['required', 'numeric', 'min:0'],
            'variations.*.stock' => ['required', 'integer', 'min:0'],
            'variations.*.is_active' => ['nullable', 'boolean'],
            'variations.*.combination' => ['required', 'array', 'min:1'],
            'variations.*.combination.*.group_code' => ['required', 'string', 'max:64'],
            'variations.*.combination.*.value' => ['required', 'string', 'max:64'],
            'existing_media' => ['nullable', 'array'],
            'existing_media.*.id' => ['required', 'integer', Rule::exists('product_media', 'id')],
            'existing_media.*.alt_text' => ['nullable', 'string', 'max:255'],
            'existing_media.*.sort_order' => ['nullable', 'integer', 'min:0'],
            'existing_media.*.is_primary' => ['nullable', 'boolean'],
            'existing_media.*.remove' => ['nullable', 'boolean'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $product = $this->product();
                $templates = FieldTemplate::query()->whereNull('product_id')->where('is_active', true)->orderBy('sort_order')->get();

                foreach ($templates as $template) {
                    $value = $this->input("field_values.{$template->id}");

                    if ($template->field_type === FieldType::Checkbox) {
                        $selectedValues = collect(is_array($value) ? $value : [])
                            ->map(fn(mixed $item): string => trim((string) $item))
                            ->filter()
                            ->values();

                        if ($template->is_required && $selectedValues->isEmpty()) {
                            $validator->errors()->add("field_values.{$template->id}", 'Bu alan zorunludur.');
                        }

                        if ($template->field_type->supportsOptions() && $selectedValues->diff($template->options ?? [])->isNotEmpty()) {
                            $validator->errors()->add("field_values.{$template->id}", 'Secilen checkbox degerleri gecersiz.');
                        }

                        continue;
                    }

                    $scalarValue = filled($value) ? (string) $value : null;

                    if ($template->is_required && blank($scalarValue)) {
                        $validator->errors()->add("field_values.{$template->id}", 'Bu alan zorunludur.');
                    }

                    if ($scalarValue !== null && $template->field_type->supportsOptions() && ! in_array($scalarValue, $template->options ?? [], true)) {
                        $validator->errors()->add("field_values.{$template->id}", 'Secilen deger gecersiz.');
                    }
                }

                $productSpecificIds = collect($this->input('product_specific_fields', []))
                    ->pluck('id')
                    ->filter()
                    ->map(fn(mixed $id): int => (int) $id);

                if ($productSpecificIds->isNotEmpty()) {
                    $matchingCount = FieldTemplate::query()
                        ->where('product_id', $product?->id)
                        ->whereIn('id', $productSpecificIds)
                        ->count();

                    if ($matchingCount !== $productSpecificIds->count()) {
                        $validator->errors()->add('product_specific_fields', 'Urun bazli alanlar yalnizca ilgili urune ait olabilir.');
                    }
                }

                $globalKeys = $templates->pluck('key');
                $productSpecificKeys = collect($this->input('product_specific_fields', []))->pluck('key');
                $duplicateKeys = $globalKeys->merge($productSpecificKeys)->filter()->countBy()->filter(fn(int $count): bool => $count > 1)->keys();

                foreach ($duplicateKeys as $duplicateKey) {
                    $validator->errors()->add('product_specific_fields', "[{$duplicateKey}] alan anahtari birden fazla kez kullanilamaz.");
                }

                foreach ($this->input('product_specific_fields', []) as $index => $fieldData) {
                    $fieldType = FieldType::from((string) $fieldData['field_type']);
                    $options = $fieldData['options'] ?? [];

                    if ($fieldType->supportsOptions() && blank($options)) {
                        $validator->errors()->add("product_specific_fields.{$index}.options", 'Select, checkbox ve radio alanlari icin secenek girmelisiniz.');
                    }

                    if ($fieldType === FieldType::Checkbox) {
                        $selectedValues = collect(is_array($fieldData['value'] ?? null) ? $fieldData['value'] : [])
                            ->map(fn(mixed $item): string => trim((string) $item))
                            ->filter()
                            ->values();

                        if (($fieldData['is_required'] ?? false) && $selectedValues->isEmpty()) {
                            $validator->errors()->add("product_specific_fields.{$index}.value", 'Bu alan zorunludur.');
                        }

                        if ($fieldType->supportsOptions() && $selectedValues->diff($options)->isNotEmpty()) {
                            $validator->errors()->add("product_specific_fields.{$index}.value", 'Secilen checkbox degerleri gecersiz.');
                        }

                        continue;
                    }

                    $scalarValue = filled($fieldData['value'] ?? null) ? (string) $fieldData['value'] : null;

                    if (($fieldData['is_required'] ?? false) && blank($scalarValue)) {
                        $validator->errors()->add("product_specific_fields.{$index}.value", 'Bu alan zorunludur.');
                    }

                    if ($scalarValue !== null && $fieldType->supportsOptions() && ! in_array($scalarValue, $options, true)) {
                        $validator->errors()->add("product_specific_fields.{$index}.value", 'Secilen deger gecersiz.');
                    }
                }

                $optionGroups = collect($this->input('option_groups', []));
                $groupCodes = $optionGroups->pluck('code');
                $duplicateGroupCodes = $groupCodes->countBy()->filter(fn(int $count): bool => $count > 1)->keys();

                foreach ($duplicateGroupCodes as $duplicateCode) {
                    $validator->errors()->add('option_groups', "[{$duplicateCode}] varyasyon grup kodu birden fazla kez kullanilamaz.");
                }

                $availableOptions = [];

                foreach ($optionGroups as $groupIndex => $group) {
                    $values = collect($group['values'] ?? []);
                    $duplicateValues = $values->pluck('value')->countBy()->filter(fn(int $count): bool => $count > 1)->keys();

                    foreach ($duplicateValues as $duplicateValue) {
                        $validator->errors()->add("option_groups.{$groupIndex}.values", "[{$duplicateValue}] degeri [{$group['code']}] grubunda birden fazla kez kullanilamaz.");
                    }

                    $availableOptions[(string) $group['code']] = $values->pluck('value')->map(fn(mixed $value): string => (string) $value)->all();
                }

                $variations = collect($this->input('variations', []));

                if ($variations->isNotEmpty() && $optionGroups->isEmpty()) {
                    $validator->errors()->add('variations', 'Varyasyon kombinasyonlari icin en az bir secenek grubu tanimlanmalidir.');
                }

                $signatures = [];

                foreach ($variations as $variationIndex => $variation) {
                    $combination = collect($variation['combination'] ?? []);
                    $combinationCodes = $combination->pluck('group_code');
                    $duplicateCombinationCodes = $combinationCodes->countBy()->filter(fn(int $count): bool => $count > 1)->keys();

                    foreach ($duplicateCombinationCodes as $duplicateCode) {
                        $validator->errors()->add("variations.{$variationIndex}.combination", "[{$duplicateCode}] grubu ayni varyasyon icinde tekrar edemez.");
                    }

                    if ($optionGroups->isNotEmpty() && $combination->count() !== $optionGroups->count()) {
                        $validator->errors()->add("variations.{$variationIndex}.combination", 'Her varyasyon tum secenek gruplari icin bir deger tanimlamalidir.');
                    }

                    foreach ($combination as $combinationIndex => $item) {
                        $groupCode = (string) ($item['group_code'] ?? '');
                        $value = (string) ($item['value'] ?? '');

                        if (! array_key_exists($groupCode, $availableOptions)) {
                            $validator->errors()->add("variations.{$variationIndex}.combination.{$combinationIndex}.group_code", "[{$groupCode}] grubu tanimli degil.");

                            continue;
                        }

                        if (! in_array($value, $availableOptions[$groupCode], true)) {
                            $validator->errors()->add("variations.{$variationIndex}.combination.{$combinationIndex}.value", "[{$value}] degeri [{$groupCode}] grubu icin tanimli degil.");
                        }
                    }

                    $signature = $combination
                        ->map(fn(array $item): array => ['group_code' => (string) $item['group_code'], 'value' => (string) $item['value']])
                        ->sortBy('group_code')
                        ->map(fn(array $item): string => "{$item['group_code']}={$item['value']}")
                        ->implode('|');

                    if (filled($signature) && in_array($signature, $signatures, true)) {
                        $validator->errors()->add('variations', 'Varyasyon kombinasyonlari benzersiz olmalidir.');
                    }

                    if (filled($signature)) {
                        $signatures[] = $signature;
                    }
                }
            },
        ];
    }

    private function product(): ?Product
    {
        $product = $this->route('product');

        if ($product instanceof Product) {
            return $product;
        }

        if (filled($product)) {
            return Product::query()->find($product);
        }

        return null;
    }

    private function normalizeOptions(mixed $options): array
    {
        if ($options === null) {
            return [];
        }

        $items = is_array($options) ? $options : (preg_split('/[\r\n,]+/', (string) $options) ?: []);

        return collect($items)->map(fn(mixed $item): string => trim((string) $item))->filter()->unique()->values()->all();
    }

    private function normalizeFieldValue(string $fieldType, mixed $value): mixed
    {
        if ($fieldType === FieldType::Checkbox->value) {
            if (is_string($value)) {
                return collect(preg_split('/[\r\n,]+/', $value) ?: [])
                    ->map(fn(string $item): string => trim($item))
                    ->filter()
                    ->values()
                    ->all();
            }

            return collect(is_array($value) ? $value : [])
                ->map(fn(mixed $item): string => trim((string) $item))
                ->filter()
                ->values()
                ->all();
        }

        return filled($value) ? (string) $value : null;
    }
}
