<?php

namespace App\Actions\FieldTemplates;

use App\Models\FieldTemplate;

class UpsertFieldTemplateAction
{
    public function handle(array $data, ?FieldTemplate $fieldTemplate = null): FieldTemplate
    {
        $fieldTemplate ??= new FieldTemplate();

        $fieldTemplate->fill([
            'product_id' => null,
            'key' => $data['key'],
            'label' => $data['label'],
            'field_type' => $data['field_type'],
            'options' => $data['options'] ?? [],
            'is_required' => $data['is_required'] ?? false,
            'sort_order' => $data['sort_order'] ?? 0,
            'is_active' => $data['is_active'] ?? true,
            'is_interactive' => false,
        ]);
        $fieldTemplate->save();

        return $fieldTemplate;
    }
}
