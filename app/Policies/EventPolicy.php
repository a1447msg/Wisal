<?php

namespace App\Policies;

class EventPolicy extends OfferingPolicy
{
    protected function module(): string
    {
        return 'events';
    }
}
