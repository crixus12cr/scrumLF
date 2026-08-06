<?php

namespace App\Livewire\Tickets;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
#[Title('Tickets')]
class Index extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $status = '';

    public bool $onlyMine = false;

    /**
     * Restrict the list to the current user when using the "my tickets" route.
     */
    public function mount(): void
    {
        $this->onlyMine = request()->routeIs('my-tickets');
    }

    /**
     * Reset pagination whenever a filter changes.
     */
    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'status'], true)) {
            $this->resetPage();
        }
    }

    /**
     * Clear every active filter.
     */
    public function clearFilters(): void
    {
        $this->reset(['search', 'status']);
        $this->resetPage();
    }

    /**
     * Re-render the list so the stopwatch state and its ordering stay current.
     */
    #[On('timer-updated')]
    public function refreshList(): void {}

    /**
     * @return LengthAwarePaginator<int, Ticket>
     */
    public function getTicketsProperty(): LengthAwarePaginator
    {
        return Ticket::query()
            ->with(['assignedTo:id,name', 'createdBy:id,name', 'subtasks:id,ticket_id,status,scrum_score', 'timeLogs'])
            ->withCount('replies')
            ->withExists(['timeLogs as timer_running' => fn (Builder $query) => $query
                ->whereNull('stopped_at')
                ->where('user_id', Auth::id()),
            ])
            ->withCount('timeLogs')
            ->when($this->onlyMine, fn ($query) => $query
                ->assignedToUser(Auth::id())
                ->orderByDesc('timer_running')
                ->orderByDesc('time_logs_count')
            )
            ->when($this->status !== '', fn ($query) => $query->where('status', $this->status))
            ->when($this->search !== '', function ($query): void {
                $query->where(function ($query): void {
                    $query->where('title', 'like', "%{$this->search}%")
                        ->orWhere('ticket_number', 'like', "%{$this->search}%")
                        ->orWhere('description', 'like', "%{$this->search}%");
                });
            })
            ->latest()
            ->paginate(9);
    }

    public function render(): View
    {
        return view('livewire.tickets.index', [
            'statuses' => TicketStatus::cases(),
        ]);
    }
}
