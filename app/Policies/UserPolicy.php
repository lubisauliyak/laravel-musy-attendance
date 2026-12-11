<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->isAdmin();
    }

    public function view(User $user, User $model): bool
    {
        return $user->is_active
            && $user->isAdmin()
            && $model->group_id !== null
            && in_array((int) $model->group_id, $user->accessibleGroupIds(), true);
    }

    public function create(User $user): bool
    {
        return $user->is_active && $user->isAdmin();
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
