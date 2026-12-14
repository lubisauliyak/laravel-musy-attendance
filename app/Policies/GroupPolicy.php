<?php

namespace App\Policies;

use App\Models\Group;
use App\Models\User;

class GroupPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isSuperadmin());
    }

    public function view(User $user, Group $group): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($user->isSuperadmin()) {
            return true;
        }

        return $user->isAdmin()
            && in_array((int) $group->getKey(), $user->accessibleGroupIds(), true);
    }

    public function create(User $user): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isSuperadmin());
    }

    public function update(User $user, Group $group): bool
    {
        return $this->view($user, $group);
    }

    public function delete(User $user, Group $group): bool
    {
        return false;
    }
}
