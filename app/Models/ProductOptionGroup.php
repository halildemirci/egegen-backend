<?php

namespace App\Models;

use Database\Factories\ProductOptionGroupFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['product_id', 'name', 'code', 'sort_order'])]
class ProductOptionGroup extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'sort_order' => 'int',
        ];
    }
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
    public function values(): HasMany
    {
        return $this->hasMany(ProductOptionValue::class)->orderBy('sort_order')->orderBy('id');
    }
}
