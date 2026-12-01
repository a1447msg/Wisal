<?php

namespace App\Policies;

class AgeGroupPolicy extends ModulePolicy
{
    protected function module(): string
    {
        return 'taxonomies';
    }
}
