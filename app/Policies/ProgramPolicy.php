<?php

namespace App\Policies;

class ProgramPolicy extends OfferingPolicy
{
    protected function module(): string
    {
        return 'programs';
    }
}
