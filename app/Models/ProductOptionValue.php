<?php

namespace App\Models;

use Database\Factories\ProductOptionValueFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['product_option_group_id', 'label', 'value', 'sort_order'])]
class ProductOptionValue extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'sort_order' => 'int',
        ];
    }
    public function group(): BelongsTo
    {
        return $this->belongsTo(ProductOptionGroup::class, 'product_option_group_id');
    }
    public function variations(): BelongsToMany
    {
        return $this->belongsToMany(ProductVariation::class, 'product_variation_option_value');
    }
}
