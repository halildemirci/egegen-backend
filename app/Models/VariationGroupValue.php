<?php

namespace App\Models;

use Database\Factories\VariationGroupValueFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

#[Fillable(['group_id', 'label', 'value', 'sort_order'])]
class VariationGroupValue extends Model
{
    use HasFactory;

    public $incrementing = false;

    protected $keyType = 'string';

    protected static function newFactory(): VariationGroupValueFactory
    {
        return VariationGroupValueFactory::new();
    }

    protected static function booted(): void
    {
        static::creating(function (self $variationGroupValue): void {
            if (! filled($variationGroupValue->getKey())) {
                $variationGroupValue->{$variationGroupValue->getKeyName()} = (string) Str::uuid();
            }
        });
    }

    protected function casts(): array
    {
        return [
            'sort_order' => 'int',
        ];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(VariationGroup::class, 'group_id');
    }
}
