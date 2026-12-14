<?php

namespace App\Policies;

use App\Enums\GroupLevel;
use App\Models\Position;
use App\Models\User;

class PositionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isSuperadmin());
    }

    public function view(User $user, Position $position): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($user->isSuperadmin()) {
            return true;
        }

        return $user->isAdmin()
            && in_array((int) $position->group_id, $user->accessibleGroupIds(), true);
    }

    public function create(User $user): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($user->isSuperadmin()) {
            return true;
        }

        return $user->isAdmin()
            && $user->group?->level === GroupLevel::Daerah;
    }

    public function update(User $user, Position $position): bool
    {
        if (! $this->create($user)) {
            return false;
        }

        if ($user->isSuperadmin()) {
            return true;
        }

        return in_array((int) $position->group_id, $user->accessibleGroupIds(), true);
    }

    public function delete(User $user, Position $position): bool
    {
        return false;
    }
}
