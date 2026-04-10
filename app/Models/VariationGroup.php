<?php

namespace App\Models;

use Database\Factories\VariationGroupFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable(['name', 'code', 'sort_order'])]
class VariationGroup extends Model
{
    use HasFactory;

    public $incrementing = false;

    protected $keyType = 'string';

    protected static function newFactory(): VariationGroupFactory
    {
        return VariationGroupFactory::new();
    }

    protected static function booted(): void
    {
        static::creating(function (self $variationGroup): void {
            if (! filled($variationGroup->getKey())) {
                $variationGroup->{$variationGroup->getKeyName()} = (string) Str::uuid();
            }
        });
    }

    protected function casts(): array
    {
        return [
            'sort_order' => 'int',
        ];
    }

    public function values(): HasMany
    {
        return $this->hasMany(VariationGroupValue::class, 'group_id')->orderBy('sort_order')->orderBy('id');
    }
}
