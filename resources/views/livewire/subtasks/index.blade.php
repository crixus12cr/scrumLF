<div class="space-y-6">
    <x-page-heading
        title="Mis subtareas"
        subtitle="Todas las subtareas que tienes asignadas, en cualquier ticket."
    />

    <flux:select wire:model.live="status" class="max-w-56">
        <flux:select.option value="">Todos los estados</flux:select.option>
        @foreach ($statuses as $case)
            <flux:select.option value="{{ $case->value }}">{{ $case->label() }}</flux:select.option>
        @endforeach
    </flux:select>

    @if ($this->subtasks->isEmpty())
        <div class="flex flex-col items-center gap-3 rounded-xl border border-dashed border-zinc-300 py-16 dark:border-zinc-700">
            <flux:icon.check-circle class="size-10 text-zinc-400" />
            <flux:heading>Nada por aquí</flux:heading>
            <flux:subheading>No tienes subtareas asignadas con ese filtro.</flux:subheading>
        </div>
    @else
        <div class="divide-y divide-zinc-200 rounded-xl border border-zinc-200 dark:divide-zinc-700 dark:border-zinc-700">
            @foreach ($this->subtasks as $subtask)
                <div
                    class="relative flex flex-wrap items-center gap-3 p-4 transition hover:bg-zinc-50 dark:hover:bg-zinc-800/50"
                    wire:key="my-subtask-{{ $subtask->id }}"
                >
                    <div class="min-w-0 flex-1 space-y-1">
                        <flux:text size="sm" class="font-mono text-zinc-500 dark:text-zinc-400">
                            {{ $subtask->ticket->ticket_number }} · {{ $subtask->ticket->title }}
                        </flux:text>

                        <a
                            href="{{ route('tickets.show', $subtask->ticket) }}"
                            wire:navigate.hover
                            class="after:absolute after:inset-0 after:content-['']"
                        >
                            <flux:heading class="truncate hover:underline">{{ $subtask->title }}</flux:heading>
                        </a>
                    </div>

                    <div class="flex shrink-0 items-center gap-2">
                        @if ($subtask->estimated_time_minutes)
                            <flux:tooltip content="Tiempo estimado">
                                <flux:badge size="sm" color="zinc" icon="clock" class="tabular-nums">
                                    {{ App\Models\TimeLog::formatSeconds($subtask->estimated_time_minutes * 60) }}
                                </flux:badge>
                            </flux:tooltip>
                        @endif

                        @if ($subtask->scrum_score)
                            <flux:badge :color="$subtask->scrum_score->color()" size="sm" class="tabular-nums">
                                {{ $subtask->scrum_score->value }} pts
                            </flux:badge>
                        @endif

                        <flux:badge :color="$subtask->status->color()" size="sm">
                            {{ $subtask->status->label() }}
                        </flux:badge>

                        @can('track', $subtask)
                            <livewire:timer :subtask="$subtask" compact :key="'timer-subtask-'.$subtask->id" />
                        @endcan
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
