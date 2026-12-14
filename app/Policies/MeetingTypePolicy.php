<?php

namespace App\Policies;

use App\Models\MeetingType;
use App\Models\User;

class MeetingTypePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isSuperadmin());
    }

    public function view(User $user, MeetingType $meetingType): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($user->isSuperadmin()) {
            return true;
        }

        return $user->isAdmin()
            && in_array((int) $meetingType->group_id, $user->accessibleGroupIds(), true);
    }

    public function create(User $user): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isSuperadmin());
    }

    public function update(User $user, MeetingType $meetingType): bool
    {
        return $this->view($user, $meetingType);
    }

    public function delete(User $user, MeetingType $meetingType): bool
    {
        return false;
    }
}
