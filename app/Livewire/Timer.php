<?php

namespace App\Livewire;

use App\Enums\SubtaskStatus;
use App\Enums\TicketStatus;
use App\Models\Subtask;
use App\Models\Ticket;
use App\Models\TimeLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Component;

/**
 * Start, pause and finish the stopwatch of a ticket or one of its subtasks.
 */
class Timer extends Component
{
    public ?Ticket $ticket = null;

    public ?Subtask $subtask = null;

    public bool $compact = false;

    /**
     * Laravel resolves the unused model hint into a blank instance, so only
     * a persisted model counts as the tracked target.
     */
    public function mount(?Ticket $ticket = null, ?Subtask $subtask = null, bool $compact = false): void
    {
        $this->ticket = $ticket?->exists ? $ticket : null;
        $this->subtask = $subtask?->exists ? $subtask : null;
        $this->compact = $compact;
    }

    /**
     * Open a new segment and move the item into progress.
     */
    public function start(): void
    {
        $this->authorizeTimer();

        $target = $this->target();
        $target->startTimer(Auth::user());

        $this->moveToInProgress($target);

        $this->dispatch('timer-updated');
    }

    /**
     * Close the open segment, leaving the status untouched.
     */
    public function pause(): void
    {
        $this->authorizeTimer();

        $this->target()->pauseTimer(Auth::user());

        $this->dispatch('timer-updated');
    }

    /**
     * Close the open segment and mark the item as done.
     */
    public function finish(): void
    {
        $this->authorizeTimer();

        $target = $this->target();
        $target->pauseTimer(Auth::user());

        $target->update([
            'status' => $target instanceof Ticket ? TicketStatus::Done : SubtaskStatus::Done,
        ]);

        $this->dispatch('timer-updated');
    }

    /**
     * The ticket or subtask being tracked.
     */
    public function target(): Ticket|Subtask
    {
        return $this->ticket ?? $this->subtask;
    }

    /**
     * A ticket needs edit rights, while a subtask only needs to be yours.
     */
    private function authorizeTimer(): void
    {
        if ($this->ticket !== null) {
            $this->authorize('update', $this->ticket);

            return;
        }

        $this->authorize('track', $this->subtask);
    }

    /**
     * Only pending items move forward; anything already running stays as it is.
     */
    private function moveToInProgress(Model $target): void
    {
        if ($target instanceof Ticket && $target->status === TicketStatus::Pending) {
            $target->update(['status' => TicketStatus::InProgress]);
        }

        if ($target instanceof Subtask && $target->status === SubtaskStatus::Pending) {
            $target->update(['status' => SubtaskStatus::InProgress]);
        }
    }

    public function render(): View
    {
        $target = $this->target();
        $target->loadMissing('timeLogs');

        return view('livewire.timer', [
            'running' => $target->isRunningFor(Auth::user()),
            'wasStarted' => $target->was_started,
            'elapsedSeconds' => $target->tracked_seconds,
            'elapsedLabel' => TimeLog::formatSecondsPrecise($target->tracked_seconds),
        ]);
    }
}
