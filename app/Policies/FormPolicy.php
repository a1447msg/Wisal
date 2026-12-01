<?php

namespace App\Policies;

class FormPolicy extends ModulePolicy
{
    protected function module(): string
    {
        return 'forms';
    }
}
