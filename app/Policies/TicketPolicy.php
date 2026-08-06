<?php

namespace App\Policies;

use App\Models\Ticket;
use App\Models\User;

class TicketPolicy
{
    /**
     * Every member can browse the board.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Tickets are visible to the whole team.
     */
    public function view(User $user, Ticket $ticket): bool
    {
        return true;
    }

    /**
     * Only the lead engineer opens new tickets.
     */
    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * The lead engineer and the assignee may edit the ticket,
     * manage its subtasks and post replies.
     */
    public function update(User $user, Ticket $ticket): bool
    {
        return $user->isAdmin() || $ticket->assigned_to === $user->id;
    }

    /**
     * Only the lead engineer removes tickets.
     */
    public function delete(User $user, Ticket $ticket): bool
    {
        return $user->isAdmin();
    }

    /**
     * Only the lead engineer changes who is responsible.
     */
    public function assign(User $user, Ticket $ticket): bool
    {
        return $user->isAdmin();
    }
}
