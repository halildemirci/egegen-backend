<?php

namespace App\Models;

use App\FieldType;
use Database\Factories\FieldTemplateFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['product_id', 'key', 'label', 'field_type', 'options', 'is_required', 'sort_order', 'is_active', 'is_interactive'])]
class FieldTemplate extends Model
{
    use HasFactory;

    protected static function newFactory(): FieldTemplateFactory
    {
        return FieldTemplateFactory::new();
    }

    protected function casts(): array
    {
        return [
            'field_type' => FieldType::class,
            'options' => 'array',
            'is_required' => 'bool',
            'sort_order' => 'int',
            'is_active' => 'bool',
            'is_interactive' => 'bool',
        ];
    }

    public function productFieldValues(): HasMany
    {
        return $this->hasMany(ProductFieldValue::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
