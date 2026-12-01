<?php

namespace App\Policies;

class AudiencePolicy extends ModulePolicy
{
    protected function module(): string
    {
        return 'taxonomies';
    }
}
