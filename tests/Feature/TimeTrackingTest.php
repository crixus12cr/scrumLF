<?php

use App\Enums\SubtaskStatus;
use App\Enums\TicketStatus;
use App\Livewire\Tickets\Subtasks as SubtaskList;
use App\Livewire\Timer;
use App\Models\Ticket;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->lead = User::factory()->create(['is_admin' => true]);
    $this->assignee = User::factory()->create();
    $this->outsider = User::factory()->create();

    $this->ticket = Ticket::create([
        'ticket_number' => 'TK-0001',
        'title' => 'Demo',
        'status' => TicketStatus::Pending,
        'estimated_time_minutes' => 120,
        'created_by' => $this->lead->id,
        'assigned_to' => $this->assignee->id,
    ]);

    $this->subtask = $this->ticket->subtasks()->create([
        'title' => 'Validar sesion',
        'status' => SubtaskStatus::Pending,
        'scrum_score' => 3,
        'estimated_time_minutes' => 60,
        'socialization_notes' => 'Se corrigio el refresh del token.',
    ]);

    $this->secondSubtask = $this->ticket->subtasks()->create([
        'title' => 'Refrescar el token',
        'status' => SubtaskStatus::Pending,
    ]);
});

it('opens a segment and moves the ticket into progress when started', function (): void {
    Livewire::actingAs($this->assignee)
        ->test(Timer::class, ['ticket' => $this->ticket])
        ->call('start')
        ->assertHasNoErrors();

    expect($this->ticket->fresh()->status)->toBe(TicketStatus::InProgress)
        ->and($this->ticket->timeLogs()->count())->toBe(1)
        ->and($this->ticket->timeLogs()->first()->stopped_at)->toBeNull();
});

it('closes the segment and stores its duration when paused', function (): void {
    $component = Livewire::actingAs($this->assignee)
        ->test(Timer::class, ['ticket' => $this->ticket])
        ->call('start');

    $this->travel(90)->seconds();

    $component->call('pause')->assertHasNoErrors();

    $log = $this->ticket->timeLogs()->first();

    expect($log->stopped_at)->not->toBeNull()
        ->and($log->duration_seconds)->toBe(90)
        ->and($this->ticket->fresh()->status)->toBe(TicketStatus::InProgress);
});

it('pauses the work of another ticket when a new one starts', function (): void {
    $other = Ticket::create([
        'ticket_number' => 'TK-0002',
        'title' => 'Otro',
        'status' => TicketStatus::Pending,
        'created_by' => $this->lead->id,
        'assigned_to' => $this->assignee->id,
    ]);

    Livewire::actingAs($this->assignee)
        ->test(Timer::class, ['ticket' => $this->ticket])
        ->call('start');

    $this->travel(30)->seconds();

    Livewire::actingAs($this->assignee)
        ->test(Timer::class, ['ticket' => $other])
        ->call('start');

    expect($this->ticket->timeLogs()->first()->duration_seconds)->toBe(30)
        ->and($this->subtask->timeLogs()->first()->duration_seconds)->toBe(30)
        ->and($other->timeLogs()->first()->stopped_at)->toBeNull();
});

it('starts the first subtask along with the ticket', function (): void {
    Livewire::actingAs($this->assignee)
        ->test(Timer::class, ['ticket' => $this->ticket])
        ->call('start')
        ->assertHasNoErrors();

    expect($this->subtask->fresh()->status)->toBe(SubtaskStatus::InProgress)
        ->and($this->subtask->timeLogs()->whereNull('stopped_at')->count())->toBe(1)
        ->and($this->secondSubtask->timeLogs()->count())->toBe(0);
});

it('resumes the subtask already in progress instead of the first one', function (): void {
    $this->secondSubtask->update(['status' => SubtaskStatus::InProgress]);

    Livewire::actingAs($this->assignee)
        ->test(Timer::class, ['ticket' => $this->ticket])
        ->call('start');

    expect($this->secondSubtask->timeLogs()->whereNull('stopped_at')->count())->toBe(1)
        ->and($this->subtask->timeLogs()->count())->toBe(0);
});

it('starts the ticket clock when the work begins on a subtask', function (): void {
    Livewire::actingAs($this->assignee)
        ->test(Timer::class, ['subtask' => $this->secondSubtask])
        ->call('start')
        ->assertHasNoErrors();

    expect($this->ticket->fresh()->status)->toBe(TicketStatus::InProgress)
        ->and($this->ticket->timeLogs()->whereNull('stopped_at')->count())->toBe(1)
        ->and($this->secondSubtask->timeLogs()->whereNull('stopped_at')->count())->toBe(1);
});

it('runs a single subtask at a time under the same ticket', function (): void {
    Livewire::actingAs($this->assignee)
        ->test(Timer::class, ['subtask' => $this->subtask])
        ->call('start');

    $this->travel(45)->seconds();

    Livewire::actingAs($this->assignee)
        ->test(Timer::class, ['subtask' => $this->secondSubtask])
        ->call('start');

    expect($this->subtask->timeLogs()->first()->duration_seconds)->toBe(45)
        ->and($this->secondSubtask->timeLogs()->whereNull('stopped_at')->count())->toBe(1)
        ->and($this->ticket->timeLogs()->whereNull('stopped_at')->count())->toBe(1);
});

it('pauses the running subtasks when the ticket is paused', function (): void {
    $component = Livewire::actingAs($this->assignee)
        ->test(Timer::class, ['ticket' => $this->ticket])
        ->call('start');

    $this->travel(60)->seconds();

    $component->call('pause');

    expect($this->ticket->timeLogs()->whereNull('stopped_at')->count())->toBe(0)
        ->and($this->subtask->timeLogs()->first()->duration_seconds)->toBe(60);
});

it('pauses the ticket clock when the running subtask is finished', function (): void {
    Livewire::actingAs($this->assignee)
        ->test(Timer::class, ['ticket' => $this->ticket])
        ->call('start');

    $this->travel(60)->seconds();

    Livewire::actingAs($this->assignee)
        ->test(Timer::class, ['subtask' => $this->subtask])
        ->call('finish');

    expect($this->subtask->fresh()->status)->toBe(SubtaskStatus::Done)
        ->and($this->ticket->timeLogs()->first()->duration_seconds)->toBe(60)
        ->and($this->ticket->fresh()->status)->toBe(TicketStatus::InProgress);
});

it('resumes the ticket clock when the next subtask starts', function (): void {
    Livewire::actingAs($this->assignee)
        ->test(Timer::class, ['ticket' => $this->ticket])
        ->call('start');

    Livewire::actingAs($this->assignee)
        ->test(Timer::class, ['subtask' => $this->subtask])
        ->call('finish');

    Livewire::actingAs($this->assignee)
        ->test(Timer::class, ['subtask' => $this->secondSubtask])
        ->call('start');

    expect($this->ticket->timeLogs()->whereNull('stopped_at')->count())->toBe(1)
        ->and($this->ticket->timeLogs()->count())->toBe(2);
});

it('redraws a stopwatch when another one reports a change', function (): void {
    $subtaskTimer = Livewire::actingAs($this->assignee)
        ->test(Timer::class, ['subtask' => $this->subtask])
        ->assertSee('Empezar');

    Livewire::actingAs($this->assignee)
        ->test(Timer::class, ['ticket' => $this->ticket])
        ->call('start');

    $subtaskTimer->dispatch('timer-updated')->assertSee('Pausar');
});

it('releases the ticket clock when a subtask is checked off the list', function (): void {
    Livewire::actingAs($this->assignee)
        ->test(Timer::class, ['ticket' => $this->ticket])
        ->call('start');

    $this->travel(30)->seconds();

    Livewire::actingAs($this->assignee)
        ->test(SubtaskList::class, ['ticket' => $this->ticket])
        ->call('toggleStatus', $this->subtask->id)
        ->assertHasNoErrors();

    expect($this->subtask->fresh()->status)->toBe(SubtaskStatus::Done)
        ->and($this->subtask->timeLogs()->first()->duration_seconds)->toBe(30)
        ->and($this->ticket->timeLogs()->first()->duration_seconds)->toBe(30);
});

it('closes the ticket and its pending subtasks when finished', function (): void {
    $component = Livewire::actingAs($this->assignee)
        ->test(Timer::class, ['ticket' => $this->ticket])
        ->call('start');

    $this->travel(120)->seconds();

    $component->call('finish')->assertHasNoErrors();

    expect($this->ticket->fresh()->status)->toBe(TicketStatus::Done)
        ->and($this->subtask->fresh()->status)->toBe(SubtaskStatus::Done)
        ->and($this->secondSubtask->fresh()->status)->toBe(SubtaskStatus::Done)
        ->and($this->ticket->timeLogs()->whereNull('stopped_at')->count())->toBe(0)
        ->and($this->subtask->timeLogs()->first()->duration_seconds)->toBe(120);
});

it('resumes into a second segment and adds up both', function (): void {
    $component = Livewire::actingAs($this->assignee)
        ->test(Timer::class, ['subtask' => $this->subtask])
        ->call('start');

    $this->travel(60)->seconds();
    $component->call('pause');

    $component->call('start');
    $this->travel(40)->seconds();
    $component->call('pause');

    $subtask = $this->subtask->fresh()->load('timeLogs');

    expect($subtask->timeLogs)->toHaveCount(2)
        ->and($subtask->tracked_seconds)->toBe(100);
});

it('marks the item as done when finished', function (): void {
    Livewire::actingAs($this->assignee)
        ->test(Timer::class, ['subtask' => $this->subtask])
        ->call('start')
        ->call('finish')
        ->assertHasNoErrors();

    expect($this->subtask->fresh()->status)->toBe(SubtaskStatus::Done)
        ->and($this->subtask->timeLogs()->whereNull('stopped_at')->count())->toBe(0);
});

it('blocks a member who cannot update the ticket', function (): void {
    Livewire::actingAs($this->outsider)
        ->test(Timer::class, ['ticket' => $this->ticket])
        ->call('start')
        ->assertForbidden();

    expect($this->ticket->timeLogs()->count())->toBe(0);
});

it('lets the subtask owner run its stopwatch without ticket rights', function (): void {
    $this->subtask->update(['assigned_to' => $this->outsider->id]);

    Livewire::actingAs($this->outsider)
        ->test(Timer::class, ['subtask' => $this->subtask])
        ->call('start')
        ->assertHasNoErrors();

    expect($this->subtask->timeLogs()->count())->toBe(1);

    Livewire::actingAs($this->outsider)
        ->test(Timer::class, ['ticket' => $this->ticket])
        ->call('start')
        ->assertForbidden();
});

it('blocks someone with no claim on the subtask', function (): void {
    Livewire::actingAs($this->outsider)
        ->test(Timer::class, ['subtask' => $this->subtask])
        ->call('start')
        ->assertForbidden();

    expect($this->subtask->timeLogs()->count())->toBe(0);
});

it('counts the shared time once instead of adding both clocks', function (): void {
    Livewire::actingAs($this->assignee)
        ->test(Timer::class, ['ticket' => $this->ticket])
        ->call('start');

    $this->travel(120)->seconds();

    Livewire::actingAs($this->assignee)
        ->test(Timer::class, ['subtask' => $this->subtask])
        ->call('finish');

    Livewire::actingAs($this->assignee)
        ->test(Timer::class, ['subtask' => $this->secondSubtask])
        ->call('start');

    $this->travel(60)->seconds();

    Livewire::actingAs($this->assignee)
        ->test(Timer::class, ['subtask' => $this->secondSubtask])
        ->call('pause');

    $ticket = $this->ticket->fresh()->load(['timeLogs', 'subtasks.timeLogs']);

    expect($ticket->timeLogs)->toHaveCount(2)
        ->and($ticket->tracked_seconds)->toBe(180)
        ->and($ticket->total_tracked_seconds)->toBe(180);
});

it('builds a jira ready summary with times and subtask notes', function (): void {
    Livewire::actingAs($this->assignee)
        ->test(Timer::class, ['subtask' => $this->subtask])
        ->call('start');

    $this->travel(3600)->seconds();

    Livewire::actingAs($this->assignee)
        ->test(Timer::class, ['subtask' => $this->subtask])
        ->call('pause');

    $text = $this->ticket->fresh()
        ->load(['assignedTo', 'timeLogs', 'subtasks.assignedTo', 'subtasks.timeLogs'])
        ->generateSocializationText();

    expect($text)->toContain('TK-0001 - Demo')
        ->and($text)->toContain('RESPONSABLE: '.$this->assignee->name)
        ->and($text)->toContain('[ ] Validar sesion (3 pts) - En progreso')
        ->and($text)->toContain('Estimado: 1h 00m | Real: 1h 00m')
        ->and($text)->toContain('Se corrigio el refresh del token.')
        ->and($text)->toContain('TIEMPO ESTIMADO DEL TICKET: 2h 00m')
        ->and($text)->toContain('TIEMPO REAL: 1h 00m')
        ->and($text)->toContain('AVANCE: 0% (0 de 2 subtareas)');
});

it('keeps times and story points out of the client summary', function (): void {
    Livewire::actingAs($this->assignee)
        ->test(Timer::class, ['subtask' => $this->subtask])
        ->call('start');

    $this->travel(3600)->seconds();

    Livewire::actingAs($this->assignee)
        ->test(Timer::class, ['subtask' => $this->subtask])
        ->call('finish');

    $ticket = $this->ticket->fresh()->load(['timeLogs', 'subtasks.timeLogs']);

    $text = $ticket->generateClientSummary();

    expect($text)->toContain('TK-0001 - Demo')
        ->and($text)->toContain('[x] Validar sesion - Hecha')
        ->and($text)->toContain('Se corrigio el refresh del token.')
        ->and($text)->toContain('AVANCE: 50%')
        ->and($text)->not->toContain('pts')
        ->and($text)->not->toContain('Estimado')
        ->and($text)->not->toContain('Real')
        ->and($text)->not->toContain('1h 00m');
});

it('copies a subtask for the client without times or points', function (): void {
    $text = $this->subtask->clientSummary();

    expect($text)->toContain('[ ] Validar sesion - Pendiente')
        ->and($text)->toContain('Se corrigio el refresh del token.')
        ->and($text)->not->toContain('pts')
        ->and($text)->not->toContain('Estimado');
});
