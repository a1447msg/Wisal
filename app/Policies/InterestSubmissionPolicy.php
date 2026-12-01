<?php

namespace App\Policies;

class InterestSubmissionPolicy extends ModulePolicy
{
    protected function module(): string
    {
        return 'interests';
    }
}
