<?php

namespace App\Policies;

use App\Models\Participant;
use App\Models\User;

class ParticipantPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->isAdmin();
    }

    public function view(User $user, Participant $participant): bool
    {
        return $user->is_active
            && $user->isAdmin()
            && in_array((int) $participant->group_id, $user->accessibleGroupIds(), true);
    }

    public function create(User $user): bool
    {
        return $user->is_active && $user->isAdmin();
    }

    public function update(User $user, Participant $participant): bool
    {
        return $this->view($user, $participant);
    }

    public function delete(User $user, Participant $participant): bool
    {
        return $this->view($user, $participant);
    }

    public function restore(User $user, Participant $participant): bool
    {
        return $this->view($user, $participant);
    }

    public function forceDelete(User $user, Participant $participant): bool
    {
        return false;
    }
}
