<?php

namespace App\Policies;

use App\Enums\GroupLevel;
use App\Models\Position;
use App\Models\User;

class PositionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->isAdmin();
    }

    public function view(User $user, Position $position): bool
    {
        return $user->is_active
            && $user->isAdmin()
            && in_array((int) $position->group_id, $user->accessibleGroupIds(), true);
    }

    public function create(User $user): bool
    {
        return $user->is_active
            && $user->isAdmin()
            && $user->group?->level === GroupLevel::Daerah;
    }

    public function update(User $user, Position $position): bool
    {
        return $this->create($user)
            && in_array((int) $position->group_id, $user->accessibleGroupIds(), true);
    }

    public function delete(User $user, Position $position): bool
    {
        return false;
    }
}
