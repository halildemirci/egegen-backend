<?php

namespace App\Models;

use Database\Factories\ProductFieldValueFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['product_id', 'field_template_id', 'value'])]
class ProductFieldValue extends Model
{
    use HasFactory;

    protected static function newFactory(): ProductFieldValueFactory
    {
        return ProductFieldValueFactory::new();
    }

    protected function casts(): array
    {
        return [
            'value' => 'array',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function fieldTemplate(): BelongsTo
    {
        return $this->belongsTo(FieldTemplate::class);
    }
}
