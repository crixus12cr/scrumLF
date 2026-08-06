<?php

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;

it('renders every page for the lead engineer', function (): void {
    $lead = User::factory()->create(['is_admin' => true]);

    $ticket = Ticket::create([
        'ticket_number' => 'TK-0001',
        'title' => 'Demo',
        'status' => TicketStatus::Pending,
        'created_by' => $lead->id,
        'assigned_to' => $lead->id,
    ]);

    $this->actingAs($lead);

    foreach ([
        route('dashboard'),
        route('tickets.index'),
        route('my-tickets'),
        route('tickets.create'),
        route('tickets.show', $ticket),
        route('tickets.edit', $ticket),
        route('subtasks.index'),
        route('users.index'),
    ] as $url) {
        $this->get($url)->assertOk();
    }
});

it('renders the board for a member without edit rights', function (): void {
    $lead = User::factory()->create(['is_admin' => true]);
    $member = User::factory()->create();

    $ticket = Ticket::create([
        'ticket_number' => 'TK-0002',
        'title' => 'Demo',
        'status' => TicketStatus::Pending,
        'created_by' => $lead->id,
    ]);

    $this->actingAs($member);

    $this->get(route('tickets.index'))->assertOk();
    $this->get(route('tickets.show', $ticket))->assertOk();
    $this->get(route('subtasks.index'))->assertOk();

    $this->get(route('tickets.create'))->assertForbidden();
    $this->get(route('tickets.edit', $ticket))->assertForbidden();
    $this->get(route('users.index'))->assertForbidden();
});
