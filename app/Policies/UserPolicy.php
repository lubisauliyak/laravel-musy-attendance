<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isSuperadmin());
    }

    public function view(User $user, User $model): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($user->isSuperadmin()) {
            return true;
        }

        if (! $user->isAdmin()) {
            return false;
        }

        if ((int) $model->getKey() === (int) $user->getKey()) {
            return true;
        }

        if ($model->group_id === null) {
            return false;
        }

        if ((int) $model->group_id === (int) $user->group_id) {
            return $model->isScanner();
        }

        return in_array((int) $model->group_id, $user->accessibleGroupIds(), true);
    }

    public function create(User $user): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isSuperadmin());
    }

    public function update(User $user, User $model): bool
    {
        return $this->view($user, $model);
    }

    public function delete(User $user, User $model): bool
    {
        return $this->view($user, $model) && (int) $user->getKey() !== (int) $model->getKey();
    }
}
