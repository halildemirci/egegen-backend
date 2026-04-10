<?php

namespace App\Models;

use Database\Factories\ProductVariationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['product_id', 'sku', 'price', 'stock', 'is_active', 'combination_signature'])]
class ProductVariation extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'stock' => 'int',
            'is_active' => 'bool',
        ];
    }
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
    public function optionValues(): BelongsToMany
    {
        return $this->belongsToMany(ProductOptionValue::class, 'product_variation_option_value')->with('group')->orderBy('product_option_values.sort_order')->orderBy('product_option_values.id');
    }
}
