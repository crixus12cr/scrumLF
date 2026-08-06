<?php

namespace App\Livewire\Subtasks;

use App\Enums\SubtaskStatus;
use App\Models\Subtask;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Mis subtareas')]
class Index extends Component
{
    #[Url(except: '')]
    public string $status = '';

    /**
     * Re-render the list so the stopwatch state and its ordering stay current.
     */
    #[On('timer-updated')]
    public function refreshSubtasks(): void {}

    /**
     * Subtasks assigned to the authenticated user, running ones first.
     *
     * @return Collection<int, Subtask>
     */
    public function getSubtasksProperty(): Collection
    {
        return Subtask::query()
            ->with(['ticket:id,ticket_number,title,status,assigned_to', 'timeLogs'])
            ->withExists(['timeLogs as timer_running' => fn (Builder $query) => $query
                ->whereNull('stopped_at')
                ->where('user_id', Auth::id()),
            ])
            ->withCount('timeLogs')
            ->assignedToUser(Auth::id())
            ->when($this->status !== '', fn ($query) => $query->where('status', $this->status))
            ->orderByDesc('timer_running')
            ->orderByDesc('time_logs_count')
            ->latest()
            ->get();
    }

    public function render(): View
    {
        return view('livewire.subtasks.index', [
            'statuses' => SubtaskStatus::cases(),
        ]);
    }
}
