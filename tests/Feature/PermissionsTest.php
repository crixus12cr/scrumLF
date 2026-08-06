<?php

use App\Enums\TicketStatus;
use App\Livewire\Tickets\Replies;
use App\Livewire\Tickets\Show;
use App\Livewire\Tickets\Subtasks;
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
        'created_by' => $this->lead->id,
        'assigned_to' => $this->assignee->id,
    ]);
});

it('lets the assignee add subtasks and replies', function (): void {
    Livewire::actingAs($this->assignee)
        ->test(Subtasks::class, ['ticket' => $this->ticket])
        ->call('create')
        ->set('title', 'Primera subtarea')
        ->set('scrum_score', 3)
        ->call('save')
        ->assertHasNoErrors();

    Livewire::actingAs($this->assignee)
        ->test(Replies::class, ['ticket' => $this->ticket])
        ->set('content', 'Voy avanzando.')
        ->call('save')
        ->assertHasNoErrors();

    expect($this->ticket->subtasks()->count())->toBe(1)
        ->and($this->ticket->replies()->count())->toBe(1);
});

it('blocks a member who is neither lead nor assignee', function (): void {
    Livewire::actingAs($this->outsider)
        ->test(Subtasks::class, ['ticket' => $this->ticket])
        ->call('create')
        ->assertForbidden();

    Livewire::actingAs($this->outsider)
        ->test(Replies::class, ['ticket' => $this->ticket])
        ->set('content', 'No debería poder.')
        ->call('save')
        ->assertForbidden();
});

it('only lets the lead reassign the ticket', function (): void {
    Livewire::actingAs($this->lead)
        ->test(Show::class, ['ticket' => $this->ticket])
        ->set('assigned_to', $this->outsider->id)
        ->assertHasNoErrors();

    expect($this->ticket->fresh()->assigned_to)->toBe($this->outsider->id);

    Livewire::actingAs($this->assignee)
        ->test(Show::class, ['ticket' => $this->ticket])
        ->set('assigned_to', $this->assignee->id)
        ->assertForbidden();
});

it('lets the assignee move the ticket status', function (): void {
    Livewire::actingAs($this->assignee)
        ->test(Show::class, ['ticket' => $this->ticket])
        ->set('status', TicketStatus::InProgress->value)
        ->assertHasNoErrors();

    expect($this->ticket->fresh()->status)->toBe(TicketStatus::InProgress);
});
