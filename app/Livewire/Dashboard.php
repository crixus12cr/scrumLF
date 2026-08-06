<?php

namespace App\Livewire;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Dashboard')]
class Dashboard extends Component
{
    /**
     * Ticket count grouped by status.
     *
     * @return array<string, int>
     */
    public function getCountsProperty(): array
    {
        return Ticket::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();
    }

    /**
     * Tickets currently assigned to the authenticated user.
     *
     * @return Collection<int, Ticket>
     */
    public function getMyTicketsProperty(): Collection
    {
        return Ticket::query()
            ->with(['assignedTo:id,name', 'subtasks:id,ticket_id,status,scrum_score', 'timeLogs'])
            ->withCount('replies')
            ->withExists(['timeLogs as timer_running' => fn (Builder $query) => $query
                ->whereNull('stopped_at')
                ->where('user_id', Auth::id()),
            ])
            ->withCount('timeLogs')
            ->assignedToUser(Auth::id())
            ->whereNot('status', TicketStatus::Done)
            ->orderByDesc('timer_running')
            ->orderByDesc('time_logs_count')
            ->latest()
            ->take(5)
            ->get();
    }

    /**
     * Most recently updated tickets across the team.
     *
     * @return Collection<int, Ticket>
     */
    public function getRecentTicketsProperty(): Collection
    {
        return Ticket::query()
            ->with(['assignedTo:id,name', 'subtasks:id,ticket_id,status,scrum_score', 'timeLogs'])
            ->withCount('replies')
            ->latest('updated_at')
            ->take(5)
            ->get();
    }

    /**
     * Re-render the lists so the stopwatch state and its ordering stay current.
     */
    #[On('timer-updated')]
    public function refreshLists(): void {}

    public function render(): View
    {
        return view('livewire.dashboard');
    }
}
