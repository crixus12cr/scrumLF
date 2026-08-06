<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    /**
     * Only the lead engineer manages the team.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Only the lead engineer adds members.
     */
    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Only the lead engineer edits members.
     */
    public function update(User $user, User $member): bool
    {
        return $user->isAdmin();
    }
}
