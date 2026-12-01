<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum RegistrationMode: string implements HasLabel
{
    case Disabled = 'disabled';
    case Open = 'open';
    case Closed = 'closed';

    public function getLabel(): string
    {
        return __('enums.registration_mode.' . $this->value);
    }
}
