<?php

namespace App\Livewire\Tickets;

use App\Enums\ScrumPoint;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class Form extends Component
{
    public ?Ticket $ticket = null;

    public string $title = '';

    public string $description = '';

    public string $jira_link = '';

    public string $status = 'pending';

    public ?int $scrum_score = null;

    public ?int $estimated_time_minutes = null;

    public ?int $assigned_to = null;

    /**
     * Load the ticket being edited, or prepare a blank one.
     */
    public function mount(?Ticket $ticket = null): void
    {
        if ($ticket?->exists) {
            $this->authorize('update', $ticket);

            $this->ticket = $ticket;
            $this->title = $ticket->title;
            $this->description = $ticket->description ?? '';
            $this->jira_link = $ticket->jira_link ?? '';
            $this->status = $ticket->status->value;
            $this->scrum_score = $ticket->scrum_score?->value;
            $this->estimated_time_minutes = $ticket->estimated_time_minutes;
            $this->assigned_to = $ticket->assigned_to;

            return;
        }

        $this->authorize('create', Ticket::class);
    }

    /**
     * Persist the ticket and go back to its detail page.
     */
    public function save(): void
    {
        $validated = $this->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'jira_link' => ['nullable', 'url', 'max:255'],
            'status' => ['required', Rule::enum(TicketStatus::class)],
            'scrum_score' => ['nullable', Rule::enum(ScrumPoint::class)],
            'estimated_time_minutes' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'assigned_to' => ['nullable', 'exists:users,id'],
        ]);

        if ($this->ticket) {
            if (! Gate::allows('assign', $this->ticket)) {
                unset($validated['assigned_to']);
            }

            $this->ticket->update($validated);
        } else {
            $this->ticket = Ticket::create([
                ...$validated,
                'ticket_number' => Ticket::nextTicketNumber(),
                'created_by' => Auth::id(),
            ]);
        }

        session()->flash('status', 'Ticket guardado correctamente.');

        $this->redirectRoute('tickets.show', $this->ticket, navigate: true);
    }

    /**
     * Team members that can take the ticket.
     *
     * @return Collection<int, User>
     */
    public function getMembersProperty(): Collection
    {
        return User::query()->orderBy('name')->get(['id', 'name']);
    }

    public function render(): View
    {
        return view('livewire.tickets.form', [
            'statuses' => TicketStatus::cases(),
            'points' => ScrumPoint::cases(),
        ]);
    }
}
