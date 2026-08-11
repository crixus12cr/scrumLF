<?php

namespace App\Livewire\Tickets;

use App\Enums\ScrumPoint;
use App\Enums\SubtaskStatus;
use App\Models\Subtask;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\On;
use Livewire\Component;

class Subtasks extends Component
{
    public Ticket $ticket;

    public bool $showForm = false;

    public ?int $editingId = null;

    public string $title = '';

    public string $description = '';

    public string $status = 'pending';

    public ?int $scrum_score = null;

    public ?int $estimated_time_minutes = null;

    public string $socialization_notes = '';

    public ?int $assigned_to = null;

    /**
     * Re-render the list so the stopwatches stay current.
     */
    #[On('timer-updated')]
    public function refreshSubtasks(): void {}

    /**
     * Open a blank subtask form.
     */
    public function create(): void
    {
        $this->authorize('update', $this->ticket);

        $this->resetForm();
        $this->showForm = true;
    }

    /**
     * Load an existing subtask into the form.
     */
    public function edit(Subtask $subtask): void
    {
        $this->authorize('update', $this->ticket);

        $this->editingId = $subtask->id;
        $this->title = $subtask->title;
        $this->description = $subtask->description ?? '';
        $this->status = $subtask->status->value;
        $this->scrum_score = $subtask->scrum_score?->value;
        $this->estimated_time_minutes = $subtask->estimated_time_minutes;
        $this->socialization_notes = $subtask->socialization_notes ?? '';
        $this->assigned_to = $subtask->assigned_to;
        $this->showForm = true;
    }

    /**
     * Create or update the subtask being edited.
     */
    public function save(): void
    {
        $this->authorize('update', $this->ticket);

        $validated = $this->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'status' => ['required', Rule::enum(SubtaskStatus::class)],
            'scrum_score' => ['nullable', Rule::enum(ScrumPoint::class)],
            'estimated_time_minutes' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'socialization_notes' => ['nullable', 'string', 'max:5000'],
            'assigned_to' => ['nullable', 'exists:users,id'],
        ]);

        if ($this->editingId) {
            Subtask::findOrFail($this->editingId)->update($validated);
        } else {
            $this->ticket->subtasks()->create($validated);
        }

        $this->resetForm();
        $this->showForm = false;
        $this->dispatch('ticket-updated');
    }

    /**
     * Cycle the subtask through the workflow statuses, releasing the ticket
     * clock when the subtask is finished.
     */
    public function toggleStatus(Subtask $subtask): void
    {
        $this->authorize('update', $this->ticket);

        $next = match ($subtask->status) {
            SubtaskStatus::Pending => SubtaskStatus::InProgress,
            SubtaskStatus::InProgress => SubtaskStatus::Done,
            SubtaskStatus::Done => SubtaskStatus::Pending,
        };

        if ($next === SubtaskStatus::Done) {
            $subtask->setRelation('ticket', $this->ticket)->finishTracking(Auth::user());
        } else {
            $subtask->update(['status' => $next]);
        }

        $this->dispatch('timer-updated');
    }

    public function delete(Subtask $subtask): void
    {
        $this->authorize('update', $this->ticket);

        $subtask->delete();

        $this->dispatch('ticket-updated');
    }

    /**
     * Clear the form whenever the modal is dismissed.
     */
    public function updatedShowForm(bool $value): void
    {
        if (! $value) {
            $this->resetForm();
        }
    }

    private function resetForm(): void
    {
        $this->reset([
            'editingId',
            'title',
            'description',
            'status',
            'scrum_score',
            'estimated_time_minutes',
            'socialization_notes',
            'assigned_to',
        ]);

        $this->resetValidation();
    }

    /**
     * @return Collection<int, Subtask>
     */
    public function getSubtasksProperty(): Collection
    {
        return $this->ticket->subtasks()
            ->with(['assignedTo:id,name', 'timeLogs'])
            ->oldest()
            ->get()
            ->each->setRelation('ticket', $this->ticket);
    }

    /**
     * @return Collection<int, User>
     */
    public function getMembersProperty(): Collection
    {
        return User::query()->orderBy('name')->get(['id', 'name']);
    }

    public function render(): View
    {
        return view('livewire.tickets.subtasks', [
            'statuses' => SubtaskStatus::cases(),
            'points' => ScrumPoint::cases(),
        ]);
    }
}
