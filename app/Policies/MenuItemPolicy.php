<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class MenuItemPolicy extends ModulePolicy
{
    protected function module(): string
    {
        return 'menus';
    }

    public function create(User $user): bool
    {
        return $this->can($user, 'update');
    }

    public function delete(User $user, Model $record): bool
    {
        return $this->can($user, 'update');
    }

    public function deleteAny(User $user): bool
    {
        return $this->can($user, 'update');
    }
}
