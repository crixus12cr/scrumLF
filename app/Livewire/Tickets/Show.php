<?php

namespace App\Livewire\Tickets;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Component;

#[Layout('components.layouts.app')]
class Show extends Component
{
    public Ticket $ticket;

    public string $status = '';

    public ?int $assigned_to = null;

    public string $socialization_result = '';

    public string $socialization_decisions = '';

    public string $socialization_observations = '';

    public function mount(Ticket $ticket): void
    {
        $this->ticket = $ticket;
        $this->status = $ticket->status->value;
        $this->assigned_to = $ticket->assigned_to;
        $this->socialization_result = $ticket->socialization_result ?? '';
        $this->socialization_decisions = $ticket->socialization_decisions ?? '';
        $this->socialization_observations = $ticket->socialization_observations ?? '';
    }

    /**
     * Move the ticket to another status.
     */
    public function updatedStatus(string $value): void
    {
        $this->authorize('update', $this->ticket);

        $this->validate(['status' => ['required', Rule::enum(TicketStatus::class)]]);

        $this->ticket->update(['status' => $value]);
    }

    /**
     * Hand the ticket over to another team member.
     */
    public function updatedAssignedTo(?string $value): void
    {
        $this->authorize('assign', $this->ticket);

        $this->validate(['assigned_to' => ['nullable', 'exists:users,id']]);

        $this->ticket->update(['assigned_to' => $value ?: null]);
    }

    /**
     * Store the closing summary of the ticket.
     */
    public function saveSummary(): void
    {
        $this->authorize('update', $this->ticket);

        $validated = $this->validate([
            'socialization_result' => ['nullable', 'string', 'max:5000'],
            'socialization_decisions' => ['nullable', 'string', 'max:5000'],
            'socialization_observations' => ['nullable', 'string', 'max:5000'],
        ]);

        $this->ticket->update($validated);

        $this->dispatch('summary-saved');
    }

    /**
     * Remove the ticket and every related record.
     */
    public function delete(): void
    {
        $this->authorize('delete', $this->ticket);

        $this->ticket->delete();

        session()->flash('status', 'Ticket eliminado.');

        $this->redirectRoute('tickets.index', navigate: true);
    }

    /**
     * Refresh the ticket when a child component changes its data.
     */
    #[On('ticket-updated')]
    #[On('timer-updated')]
    public function refreshTicket(): void
    {
        $this->ticket->refresh();
        $this->status = $this->ticket->status->value;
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
        $this->ticket->load([
            'assignedTo:id,name',
            'createdBy:id,name',
            'subtasks.assignedTo:id,name',
            'subtasks.timeLogs',
            'timeLogs',
        ]);

        return view('livewire.tickets.show', [
            'statuses' => TicketStatus::cases(),
        ]);
    }
}
