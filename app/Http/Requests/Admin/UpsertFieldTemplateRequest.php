<?php

namespace App\Http\Requests\Admin;

use App\FieldType;
use App\Models\FieldTemplate;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpsertFieldTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'options' => $this->normalizeOptions($this->input('options', $this->input('options_text'))),
        ]);
    }

    public function rules(): array
    {
        $fieldTemplate = $this->route('field_template') ?? $this->route('fieldTemplate');

        return [
            'key' => ['required', 'string', 'max:64', 'alpha_dash'],
            'label' => ['required', 'string', 'max:255'],
            'field_type' => ['required', Rule::enum(FieldType::class)],
            'options' => ['nullable', 'array'],
            'options.*' => ['string', 'max:255'],
            'is_required' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $fieldType = FieldType::from((string) $this->input('field_type'));
                $fieldTemplate = $this->route('field_template') ?? $this->route('fieldTemplate');

                if ($fieldType->supportsOptions() && blank($this->input('options'))) {
                    $validator->errors()->add('options', 'Select, checkbox ve radio alanlari icin secenek girmelisiniz.');
                }

                $query = FieldTemplate::query()
                    ->whereNull('product_id')
                    ->where('key', $this->input('key'));

                if ($fieldTemplate !== null) {
                    $query->whereKeyNot($fieldTemplate);
                }

                if ($query->exists()) {
                    $validator->errors()->add('key', 'Bu anahtar baska bir genel alan sablonunda zaten kullaniliyor.');
                }
            },
        ];
    }

    private function normalizeOptions(mixed $options): array
    {
        if ($options === null) {
            return [];
        }

        $items = is_array($options) ? $options : (preg_split('/[\r\n,]+/', (string) $options) ?: []);

        return collect($items)->map(fn(mixed $item): string => trim((string) $item))->filter()->unique()->values()->all();
    }
}
