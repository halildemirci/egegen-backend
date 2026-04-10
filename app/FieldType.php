<?php

namespace App;

enum FieldType: string
{
    case Input = 'input';
    case Select = 'select';
    case Checkbox = 'checkbox';
    case Radio = 'radio';

    public function supportsOptions(): bool
    {
        return in_array($this, [self::Select, self::Checkbox, self::Radio], true);
    }
}
