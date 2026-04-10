<?php

namespace App;

enum ProductStatus: string
{
    case Draft = 'draft';
    case Active = 'active';
    case Archived = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Taslak',
            self::Active => 'Aktif',
            self::Archived => 'Arsiv',
        };
    }
    public static function labels(): array
    {
        return collect(self::cases())->mapWithKeys(fn(self $case): array => [$case->value => $case->label()])->all();
    }
}
