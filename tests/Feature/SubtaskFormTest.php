<?php

use App\Enums\SubtaskStatus;
use App\Enums\TicketStatus;
use App\Livewire\Tickets\Subtasks;
use App\Models\Ticket;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->lead = User::factory()->create(['is_admin' => true]);

    $this->ticket = Ticket::create([
        'ticket_number' => 'TK-0001',
        'title' => 'Demo',
        'status' => TicketStatus::Pending,
        'created_by' => $this->lead->id,
        'assigned_to' => $this->lead->id,
    ]);

    $this->subtask = $this->ticket->subtasks()->create([
        'title' => 'Validar sesion',
        'description' => 'Revisar el refresh del token.',
        'status' => SubtaskStatus::InProgress,
        'scrum_score' => 3,
        'estimated_time_minutes' => 60,
    ]);
});

it('drives the modal from the component state', function (): void {
    Livewire::actingAs($this->lead)
        ->test(Subtasks::class, ['ticket' => $this->ticket])
        ->assertSet('showForm', false)
        ->assertSeeHtml('wire:model.self="showForm"');
});

it('opens the modal with the subtask already loaded', function (): void {
    Livewire::actingAs($this->lead)
        ->test(Subtasks::class, ['ticket' => $this->ticket])
        ->call('edit', $this->subtask->id)
        ->assertSet('showForm', true)
        ->assertSet('editingId', $this->subtask->id)
        ->assertSet('title', 'Validar sesion')
        ->assertSet('description', 'Revisar el refresh del token.')
        ->assertSet('status', SubtaskStatus::InProgress->value)
        ->assertSet('scrum_score', 3)
        ->assertSet('estimated_time_minutes', 60);
});

it('clears the form when the modal is dismissed', function (): void {
    Livewire::actingAs($this->lead)
        ->test(Subtasks::class, ['ticket' => $this->ticket])
        ->call('edit', $this->subtask->id)
        ->set('showForm', false)
        ->assertSet('editingId', null)
        ->assertSet('title', '')
        ->assertSet('description', '')
        ->assertSet('scrum_score', null);

    expect($this->subtask->fresh()->title)->toBe('Validar sesion');
});

it('starts a new subtask on a blank form', function (): void {
    Livewire::actingAs($this->lead)
        ->test(Subtasks::class, ['ticket' => $this->ticket])
        ->call('edit', $this->subtask->id)
        ->call('create')
        ->assertSet('showForm', true)
        ->assertSet('editingId', null)
        ->assertSet('title', '');
});

it('closes the modal after saving', function (): void {
    Livewire::actingAs($this->lead)
        ->test(Subtasks::class, ['ticket' => $this->ticket])
        ->call('create')
        ->set('title', 'Nueva subtarea')
        ->call('save')
        ->assertHasNoErrors()
        ->assertSet('showForm', false);

    expect($this->ticket->subtasks()->count())->toBe(2);
});

it('keeps the modal open when the form is invalid', function (): void {
    Livewire::actingAs($this->lead)
        ->test(Subtasks::class, ['ticket' => $this->ticket])
        ->call('create')
        ->set('title', '')
        ->call('save')
        ->assertHasErrors('title')
        ->assertSet('showForm', true);
});
