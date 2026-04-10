<?php

namespace App\Models;

use Database\Factories\ProductMediaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

#[Fillable(['product_id', 'path', 'alt_text', 'sort_order', 'is_primary'])]
class ProductMedia extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'is_primary' => 'bool',
            'sort_order' => 'int',
        ];
    }
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function publicUrl(): string
    {
        return Storage::disk(config('filesystems.default'))->url($this->path);
    }
}
