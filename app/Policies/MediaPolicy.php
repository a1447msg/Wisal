<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class MediaPolicy extends ModulePolicy
{
    protected function module(): string
    {
        return 'media';
    }

    public function view(User $user, Model $record): bool
    {
        return $this->can($user, 'view') && ($record->isPublic() || $this->can($user, 'view_private'));
    }

    public function download(User $user, Model $record): bool
    {
        return $this->view($user, $record);
    }
}
