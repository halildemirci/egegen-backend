<?php

namespace App\Http\Requests\Admin;

use App\Models\ProductType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UpsertProductTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (!filled($this->input('slug')) && is_string($this->input('name'))) {
            $this->merge([
                'slug' => Str::slug($this->string('name')->toString()),
            ]);
        }
    }
    public function rules(): array
    {
        $productType = $this->route('product_type');
        $productTypeId = $productType instanceof ProductType ? $productType->id : null;

        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('product_types', 'name')->ignore($productTypeId)],
            'slug' => ['required', 'string', 'max:255', Rule::unique('product_types', 'slug')->ignore($productTypeId)],
            'description' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
