<?php

namespace App\Policies;

use App\Enums\MeetingStatus;
use App\Models\Meeting;
use App\Models\User;

class MeetingPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isSuperadmin());
    }

    public function view(User $user, Meeting $meeting): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($user->isSuperadmin()) {
            return true;
        }

        return in_array((int) $meeting->group_id, $user->accessibleGroupIds(), true)
            && ($user->isAdmin() || $user->isScanner());
    }

    public function create(User $user): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isSuperadmin());
    }

    public function update(User $user, Meeting $meeting): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($user->isSuperadmin()) {
            return true;
        }

        return $user->isAdmin()
            && in_array((int) $meeting->group_id, $user->accessibleGroupIds(), true);
    }

    public function delete(User $user, Meeting $meeting): bool
    {
        return $this->update($user, $meeting) && $meeting->status === MeetingStatus::Draft;
    }

    public function forceDelete(User $user, Meeting $meeting): bool
    {
        return false;
    }
}
