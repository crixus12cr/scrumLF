<div class="space-y-6">
    <x-page-heading
        title="Dashboard"
        :subtitle="'Hola, '.auth()->user()->name.'. Este es el estado del tablero.'"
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

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach (App\Enums\TicketStatus::cases() as $case)
            <a
                href="{{ route('tickets.index', ['status' => $case->value]) }}"
                wire:navigate.hover
                class="flex items-center gap-4 rounded-xl border border-zinc-200 p-5 transition hover:border-zinc-300 hover:shadow-sm dark:border-zinc-700 dark:hover:border-zinc-600"
            >
                <flux:icon :icon="$case->icon()" class="size-8 shrink-0 text-zinc-400" />

                <div>
                    <flux:heading size="xl" class="tabular-nums">{{ $this->counts[$case->value] ?? 0 }}</flux:heading>
                    <flux:text size="sm" class="text-zinc-500 dark:text-zinc-400">{{ $case->label() }}</flux:text>
                </div>
            </a>
        @endforeach
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <div class="space-y-4">
            <div class="flex items-center justify-between">
                <flux:heading size="lg">Mis tickets abiertos</flux:heading>
                <flux:button size="sm" variant="ghost" :href="route('my-tickets')" wire:navigate>Ver todos</flux:button>
            </div>

            @forelse ($this->myTickets as $ticket)
                <x-ticket-card :ticket="$ticket" :key="'mine-'.$ticket->id" />
            @empty
                <div class="rounded-xl border border-dashed border-zinc-300 p-8 text-center dark:border-zinc-700">
                    <flux:text class="text-zinc-500 dark:text-zinc-400">No tienes tickets abiertos.</flux:text>
                </div>
            @endforelse
        </div>

        <div class="space-y-4">
            <div class="flex items-center justify-between">
                <flux:heading size="lg">Actividad reciente del equipo</flux:heading>
                <flux:button size="sm" variant="ghost" :href="route('tickets.index')" wire:navigate>Ver tablero</flux:button>
            </div>

            @forelse ($this->recentTickets as $ticket)
                <x-ticket-card :ticket="$ticket" :key="'recent-'.$ticket->id" />
            @empty
                <div class="rounded-xl border border-dashed border-zinc-300 p-8 text-center dark:border-zinc-700">
                    <flux:text class="text-zinc-500 dark:text-zinc-400">Todavía no hay tickets creados.</flux:text>
                </div>
            @endforelse
        </div>
    </div>
</div>
