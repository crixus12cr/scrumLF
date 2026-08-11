<?php

namespace App\Livewire;

use App\Models\Subtask;
use App\Models\Ticket;
use App\Models\TimeLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\On;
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
     * Run the ticket clock and the subtask that carries the work.
     */
    public function start(): void
    {
        $this->authorizeTimer();

        $this->target()->startTracking(Auth::user());

        $this->dispatch('timer-updated');
    }

    /**
     * Stop the clocks, leaving the status untouched.
     */
    public function pause(): void
    {
        $this->authorizeTimer();

        $this->target()->pauseTracking(Auth::user());

        $this->dispatch('timer-updated');
    }

    /**
     * Stop the clocks and mark the work as done.
     */
    public function finish(): void
    {
        $this->authorizeTimer();

        $this->target()->finishTracking(Auth::user());

        $this->dispatch('timer-updated');
    }

    /**
     * Redraw when another stopwatch of the page changes the shared state.
     */
    #[On('timer-updated')]
    public function sync(): void {}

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

    public function render(): View
    {
        $target = $this->target();
        $target->loadMissing('timeLogs');

        $elapsedSeconds = $target->tracked_seconds;

        return view('livewire.timer', [
            'running' => $target->isRunningFor(Auth::user()),
            'wasStarted' => $target->was_started,
            'elapsedSeconds' => $elapsedSeconds,
            'elapsedLabel' => TimeLog::formatSecondsPrecise($elapsedSeconds),
            'openSubtasks' => $this->ticket?->open_subtasks_count ?? 0,
        ]);
    }
}
