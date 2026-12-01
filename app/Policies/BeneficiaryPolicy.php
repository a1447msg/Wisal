<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class BeneficiaryPolicy extends ModulePolicy
{
    protected function module(): string
    {
        return 'beneficiaries';
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function delete(User $user, Model $record): bool
    {
        return false; // use the controlled "erase / anonymize" action
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function erase(User $user, Model $record): bool
    {
        return $this->can($user, 'erase');
    }

    public function export(User $user): bool
    {
        return $this->can($user, 'export');
    }
}
