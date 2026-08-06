<?php

namespace App\Policies;

use App\Models\Subtask;
use App\Models\User;

class SubtaskPolicy
{
    /**
     * The lead, whoever owns the ticket and whoever the subtask itself was
     * handed to may run its stopwatch.
     */
    public function track(User $user, Subtask $subtask): bool
    {
        return $user->isAdmin()
            || $subtask->assigned_to === $user->id
            || $subtask->ticket->assigned_to === $user->id;
    }
}
