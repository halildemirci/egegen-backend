<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpsertVariationGroupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $values = collect((array) $this->input('values', []))
            ->filter(fn(mixed $value): bool => is_array($value) && (filled($value['label'] ?? null) || filled($value['value'] ?? null)))
            ->map(function (array $value, int $index): array {
                return [
                    'label' => (string) ($value['label'] ?? ''),
                    'value' => (string) ($value['value'] ?? ''),
                    'sortOrder' => isset($value['sortOrder']) ? (int) $value['sortOrder'] : $index,
                ];
            })
            ->values()
            ->all();

        $this->merge([
            'sortOrder' => $this->filled('sortOrder') ? (int) $this->input('sortOrder') : 0,
            'values' => $values,
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'code' => [
                'required',
                'string',
                'max:100',
                'alpha_dash',
                Rule::unique('variation_groups', 'code')->ignore($this->route('variationGroup')),
            ],
            'sortOrder' => ['nullable', 'integer', 'min:0'],
            'values' => ['required', 'array', 'min:1'],
            'values.*.label' => ['required', 'string', 'max:255'],
            'values.*.value' => ['required', 'string', 'max:100', 'alpha_dash'],
            'values.*.sortOrder' => ['nullable', 'integer', 'min:0'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $duplicateValues = $this->values()->pluck('value')->countBy()->filter(fn(int $count): bool => $count > 1)->keys();

                foreach ($duplicateValues as $duplicateValue) {
                    $validator->errors()->add('values', "[{$duplicateValue}] degeri bu varyasyon grubunda birden fazla kez kullanilamaz.");
                }
            },
        ];
    }

    public function payload(): array
    {
        return [
            'name' => (string) $this->string('name'),
            'code' => (string) $this->string('code'),
            'sort_order' => (int) $this->integer('sortOrder'),
            'values' => $this->values()
                ->map(
                    fn(array $value): array => [
                        'label' => $value['label'],
                        'value' => $value['value'],
                        'sort_order' => $value['sortOrder'],
                    ],
                )
                ->all(),
        ];
    }

    private function values(): Collection
    {
        return collect($this->input('values', []));
    }
}
