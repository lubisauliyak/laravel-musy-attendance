<?php

namespace App\Policies;

use App\Enums\MeetingStatus;
use App\Models\Meeting;
use App\Models\User;

class AttendancePolicy
{
    public function record(User $user, Meeting $meeting): bool
    {
        return $user->is_active
            && $meeting->status === MeetingStatus::Published
            && in_array((int) $meeting->group_id, $user->accessibleGroupIds(), true)
            && ($user->isAdmin() || $user->isScanner());
    }

    public function correct(User $user, Meeting $meeting): bool
    {
        return $user->is_active
            && $user->isAdmin()
            && $meeting->status === MeetingStatus::Closed
            && in_array((int) $meeting->group_id, $user->accessibleGroupIds(), true);
    }
}
