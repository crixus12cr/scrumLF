<div class="space-y-6">
    <x-page-heading
        :title="$onlyMine ? 'Mis tickets' : 'Tickets'"
        :subtitle="$onlyMine ? 'Tickets de los que eres responsable.' : 'Todo el equipo puede consultar el tablero completo.'"
    >
        <x-slot:actions>
            <x-scrum-guide />

            @can('create', App\Models\Ticket::class)
                <flux:button variant="primary" icon="plus" :href="route('tickets.create')" wire:navigate>
                    Nuevo ticket
                </flux:button>
            @endcan
        </x-slot:actions>
    </x-page-heading>

    @if (session('status'))
        <flux:callout variant="success" icon="check-circle" heading="{{ session('status') }}" />
    @endif

    <div class="flex flex-wrap items-end gap-3">
        <flux:input
            wire:model.live.debounce.300ms="search"
            placeholder="Buscar por título, número o descripción..."
            icon="magnifying-glass"
            class="max-w-md flex-1"
        />

        <flux:select wire:model.live="status" class="max-w-48">
            <flux:select.option value="">Todos los estados</flux:select.option>
            @foreach ($statuses as $case)
                <flux:select.option value="{{ $case->value }}">{{ $case->label() }}</flux:select.option>
            @endforeach
        </flux:select>

        @if ($search !== '' || $status !== '')
            <flux:button variant="subtle" icon="x-mark" wire:click="clearFilters">Limpiar</flux:button>
        @endif
    </div>

    @if ($this->tickets->isEmpty())
        <div class="flex flex-col items-center gap-3 rounded-xl border border-dashed border-zinc-300 py-16 dark:border-zinc-700">
            <flux:icon.inbox class="size-10 text-zinc-400" />
            <flux:heading>No hay tickets que coincidan</flux:heading>
            <flux:subheading>Ajusta los filtros o crea un ticket nuevo.</flux:subheading>
        </div>
    @else
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($this->tickets as $ticket)
                <x-ticket-card :ticket="$ticket" :key="$ticket->id" />
            @endforeach
        </div>

        {{ $this->tickets->links() }}
    @endif
</div>
