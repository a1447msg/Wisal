<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum FieldType: string implements HasLabel
{
    case Text = 'text';
    case Textarea = 'textarea';
    case Email = 'email';
    case Phone = 'phone';
    case Select = 'select';
    case MultiSelect = 'multiselect';
    case Checkbox = 'checkbox';

    public function getLabel(): string
    {
        return __('enums.field_type.' . $this->value);
    }

    public function hasOptions(): bool
    {
        return in_array($this, [self::Select, self::MultiSelect], true);
    }
}
