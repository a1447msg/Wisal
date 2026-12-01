<?php

namespace App\Policies;

class NeighborhoodPolicy extends ModulePolicy
{
    protected function module(): string
    {
        return 'taxonomies';
    }
}
