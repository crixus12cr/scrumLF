<?php

use App\Enums\SubtaskStatus;
use App\Enums\TicketStatus;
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

it('pauses any other stopwatch the user left running', function (): void {
    Livewire::actingAs($this->assignee)
        ->test(Timer::class, ['ticket' => $this->ticket])
        ->call('start');

    $this->travel(30)->seconds();

    Livewire::actingAs($this->assignee)
        ->test(Timer::class, ['subtask' => $this->subtask])
        ->call('start');

    expect($this->ticket->timeLogs()->first()->stopped_at)->not->toBeNull()
        ->and($this->ticket->timeLogs()->first()->duration_seconds)->toBe(30)
        ->and($this->subtask->timeLogs()->first()->stopped_at)->toBeNull();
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

it('keeps the ticket total apart from its own segments', function (): void {
    Livewire::actingAs($this->assignee)
        ->test(Timer::class, ['ticket' => $this->ticket])
        ->call('start');

    $this->travel(120)->seconds();

    Livewire::actingAs($this->assignee)
        ->test(Timer::class, ['subtask' => $this->subtask])
        ->call('start');

    $this->travel(180)->seconds();

    Livewire::actingAs($this->assignee)
        ->test(Timer::class, ['subtask' => $this->subtask])
        ->call('pause');

    $ticket = $this->ticket->fresh()->load(['timeLogs', 'subtasks.timeLogs']);

    expect($ticket->tracked_seconds)->toBe(120)
        ->and($ticket->total_tracked_seconds)->toBe(300);
});

it('builds a jira ready summary with times and subtask notes', function (): void {
    Livewire::actingAs($this->assignee)
        ->test(Timer::class, ['subtask' => $this->subtask])
        ->call('start');

    $this->travel(3600)->seconds();

    Livewire::actingAs($this->assignee)
        ->test(Timer::class, ['subtask' => $this->subtask])
        ->call('pause');

    $text = $this->ticket->fresh()->load(['timeLogs', 'subtasks.timeLogs'])->generateSocializationText();

    expect($text)->toContain('TK-0001 - Demo')
        ->and($text)->toContain('[ ] Validar sesion (3 pts)')
        ->and($text)->toContain('Estimado: 1h 00m | Real: 1h 00m')
        ->and($text)->toContain('Se corrigio el refresh del token.')
        ->and($text)->toContain('TIEMPO ESTIMADO: 2h 00m')
        ->and($text)->toContain('TIEMPO REAL: 1h 00m');
});
