@props(['ticket'])

<div
    class="group relative flex flex-col gap-3 rounded-xl border border-zinc-200 bg-white p-4 transition hover:border-zinc-300 hover:shadow-md dark:border-zinc-700 dark:bg-zinc-900 dark:hover:border-zinc-600"
>
    <div class="flex items-center justify-between gap-2">
        <flux:text size="sm" class="font-mono text-zinc-500 dark:text-zinc-400">
            {{ $ticket->ticket_number }}
        </flux:text>

        <flux:badge :color="$ticket->status->color()" size="sm">
            {{ $ticket->status->label() }}
        </flux:badge>
    </div>

    <div class="space-y-1">
        <a
            href="{{ route('tickets.show', $ticket) }}"
            wire:navigate.hover
            class="after:absolute after:inset-0 after:content-['']"
        >
            <flux:heading class="line-clamp-2 group-hover:underline">{{ $ticket->title }}</flux:heading>
        </a>

        @if ($ticket->description)
            <flux:text size="sm" class="line-clamp-2 text-zinc-500 dark:text-zinc-400">
                {{ $ticket->description }}
            </flux:text>
        @endif
    </div>

    @if ($ticket->subtasks->isNotEmpty())
        <div class="space-y-1.5">
            <div class="flex items-center justify-between">
                <flux:text size="sm" class="text-zinc-500 dark:text-zinc-400">
                    {{ $ticket->completed_subtasks_count }}/{{ $ticket->subtasks->count() }} subtareas
                </flux:text>
                <flux:text size="sm" class="tabular-nums text-zinc-500 dark:text-zinc-400">
                    {{ $ticket->progress }}%
                </flux:text>
            </div>

            <div class="h-1.5 w-full overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-800">
                <div
                    class="h-full rounded-full bg-green-500 transition-all"
                    style="width: {{ $ticket->progress }}%"
                ></div>
            </div>
        </div>
    @endif

    <flux:separator class="!my-0" />

    <div class="flex items-center justify-between gap-2">
        <div class="flex items-center gap-2">
            @if ($ticket->assignedTo)
                <flux:avatar size="xs" :name="$ticket->assignedTo->name" circle />
                <flux:text size="sm" class="truncate">{{ $ticket->assignedTo->name }}</flux:text>
            @else
                <flux:badge size="sm" color="zinc" icon="user-plus">Sin asignar</flux:badge>
            @endif
        </div>

        <div class="flex shrink-0 items-center gap-2">
            @if ($ticket->estimated_time_minutes)
                <flux:tooltip content="Tiempo estimado">
                    <flux:badge size="sm" color="zinc" icon="clock" class="tabular-nums">
                        {{ App\Models\TimeLog::formatSeconds($ticket->estimated_time_minutes * 60) }}
                    </flux:badge>
                </flux:tooltip>
            @endif

            @if ($ticket->scrum_score)
                <flux:badge :color="$ticket->scrum_score->color()" size="sm" class="tabular-nums">
                    {{ $ticket->scrum_score->value }} pts
                </flux:badge>
            @endif

            @if (($ticket->replies_count ?? 0) > 0)
                <flux:text size="sm" class="flex items-center gap-1 text-zinc-500 dark:text-zinc-400">
                    <flux:icon.chat-bubble-left-ellipsis variant="micro" />
                    {{ $ticket->replies_count }}
                </flux:text>
            @endif
        </div>
    </div>

    @can('update', $ticket)
        <div class="flex justify-end">
            <livewire:timer :ticket="$ticket" compact :key="'timer-ticket-'.$ticket->id" />
        </div>
    @endcan
</div>
