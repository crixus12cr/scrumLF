<?php

namespace App\Livewire\Tickets;

use App\Models\Reply;
use App\Models\Ticket;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Component;

class Replies extends Component
{
    public Ticket $ticket;

    public string $content = '';

    /**
     * Post a new reply on the ticket.
     */
    public function save(): void
    {
        $this->authorize('update', $this->ticket);

        $validated = $this->validate([
            'content' => ['required', 'string', 'max:2000'],
        ]);

        $this->ticket->replies()->create([
            ...$validated,
            'user_id' => Auth::id(),
        ]);

        $this->reset('content');
    }

    /**
     * Remove a reply the user owns, or any reply when acting as lead.
     */
    public function delete(Reply $reply): void
    {
        abort_unless($reply->user_id === Auth::id() || Auth::user()->isAdmin(), 403);

        $reply->delete();
    }

    /**
     * @return Collection<int, Reply>
     */
    public function getRepliesProperty(): Collection
    {
        return $this->ticket->replies()->with('user:id,name')->oldestFirst()->get();
    }

    public function render(): View
    {
        return view('livewire.tickets.replies');
    }
}
