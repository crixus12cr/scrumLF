<div class="space-y-4 rounded-xl border border-zinc-200 p-6 dark:border-zinc-700">
    @php($canEdit = auth()->user()->can('update', $ticket))

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <flux:heading size="lg">Subtareas</flux:heading>
            <flux:subheading>
                {{ $this->subtasks->where('status', App\Enums\SubtaskStatus::Done)->count() }}
                de {{ $this->subtasks->count() }} completadas
                · {{ $this->subtasks->sum(fn ($subtask) => $subtask->scrum_score?->value ?? 0) }} pts estimados
            </flux:subheading>
        </div>

        @if ($canEdit)
            <flux:button size="sm" icon="plus" wire:click="create">Agregar subtarea</flux:button>
        @endif
    </div>

    @if ($this->subtasks->isEmpty())
        <flux:text class="text-zinc-500 dark:text-zinc-400">
            Este ticket todavía no tiene subtareas.
        </flux:text>
    @else
        <div class="divide-y divide-zinc-200 dark:divide-zinc-700">
            @foreach ($this->subtasks as $subtask)
                <div class="flex items-start gap-3 py-3" wire:key="subtask-{{ $subtask->id }}">
                    @if ($canEdit)
                        <flux:tooltip content="Cambiar estado">
                            <flux:button
                                size="sm"
                                variant="ghost"
                                :icon="$subtask->status === App\Enums\SubtaskStatus::Done ? 'check-circle' : 'clock'"
                                wire:click="toggleStatus({{ $subtask->id }})"
                                class="shrink-0"
                            />
                        </flux:tooltip>
                    @else
                        <flux:icon.check-circle
                            class="mt-1.5 size-5 shrink-0 {{ $subtask->status === App\Enums\SubtaskStatus::Done ? 'text-green-500' : 'text-zinc-300 dark:text-zinc-600' }}"
                        />
                    @endif

                    <div class="min-w-0 flex-1 space-y-1">
                        <flux:text class="{{ $subtask->status === App\Enums\SubtaskStatus::Done ? 'line-through opacity-60' : '' }}">
                            {{ $subtask->title }}
                        </flux:text>

                        @if ($subtask->description)
                            <flux:text size="sm" class="whitespace-pre-line text-zinc-500 dark:text-zinc-400">
                                {{ $subtask->description }}
                            </flux:text>
                        @endif

                        <div class="flex flex-wrap items-center gap-2 pt-1">
                            <flux:badge :color="$subtask->status->color()" size="sm">
                                {{ $subtask->status->label() }}
                            </flux:badge>

                            @if ($subtask->scrum_score)
                                <flux:tooltip :content="$subtask->scrum_score->description()">
                                    <flux:badge :color="$subtask->scrum_score->color()" size="sm" class="tabular-nums">
                                        {{ $subtask->scrum_score->value }} pts
                                    </flux:badge>
                                </flux:tooltip>
                            @endif

                            @if ($subtask->estimated_time_minutes)
                                <flux:tooltip content="Tiempo estimado">
                                    <flux:badge size="sm" color="zinc" icon="clock" class="tabular-nums">
                                        {{ App\Models\TimeLog::formatSeconds($subtask->estimated_time_minutes * 60) }}
                                    </flux:badge>
                                </flux:tooltip>
                            @endif

                            @if ($subtask->was_started)
                                <flux:tooltip content="Tiempo real registrado">
                                    <flux:badge
                                        size="sm"
                                        :color="$subtask->estimated_time_minutes && $subtask->tracked_seconds > $subtask->estimated_time_minutes * 60 ? 'amber' : 'green'"
                                        icon="play"
                                        class="tabular-nums"
                                    >
                                        {{ App\Models\TimeLog::formatSeconds($subtask->tracked_seconds) }}
                                    </flux:badge>
                                </flux:tooltip>
                            @endif

                            @if ($subtask->assignedTo)
                                <flux:text size="sm" class="flex items-center gap-1.5 text-zinc-500 dark:text-zinc-400">
                                    <flux:avatar size="xs" :name="$subtask->assignedTo->name" circle />
                                    {{ $subtask->assignedTo->name }}
                                </flux:text>
                            @endif
                        </div>

                        @if ($subtask->socialization_notes)
                            <div class="rounded-lg border border-zinc-200 bg-zinc-50 p-3 dark:border-zinc-700 dark:bg-zinc-800/50">
                                <flux:text size="sm" class="whitespace-pre-line text-zinc-600 dark:text-zinc-300">
                                    {{ $subtask->socialization_notes }}
                                </flux:text>
                            </div>
                        @endif

                        <div class="flex flex-wrap items-center gap-2 pt-1">
                            @can('track', $subtask)
                                <livewire:timer :subtask="$subtask" compact :key="'timer-subtask-'.$subtask->id" />
                            @endcan

                            <x-copy-button :text="$subtask->clientSummary()" label="Copiar para el cliente" />
                        </div>
                    </div>

                    @if ($canEdit)
                        <div class="flex shrink-0 items-center gap-1">
                            <flux:button size="sm" variant="ghost" icon="pencil-square" wire:click="edit({{ $subtask->id }})" />
                            <flux:button
                                size="sm"
                                variant="ghost"
                                icon="trash"
                                wire:click="delete({{ $subtask->id }})"
                                wire:confirm="¿Eliminar esta subtarea?"
                            />
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    @endif

    @if ($canEdit)
        <flux:modal wire:model.self="showForm" class="md:w-2xl">
            <form wire:submit="save" class="space-y-6">
                <div>
                    <flux:heading size="lg">{{ $editingId ? 'Editar subtarea' : 'Nueva subtarea' }}</flux:heading>
                    <flux:subheading>Del ticket {{ $ticket->ticket_number }} · {{ $ticket->title }}</flux:subheading>
                </div>

                <div class="space-y-4">
                    <flux:input wire:model="title" label="Título" placeholder="¿Qué hay que hacer?" required />

                    <flux:textarea wire:model="description" label="Descripción" rows="3" placeholder="Detalle opcional de la subtarea." />

                    <div class="grid gap-4 sm:grid-cols-2">
                        <flux:select wire:model="status" label="Estado">
                            @foreach ($statuses as $case)
                                <flux:select.option value="{{ $case->value }}">{{ $case->label() }}</flux:select.option>
                            @endforeach
                        </flux:select>

                        <flux:field>
                            <div class="flex items-center justify-between">
                                <flux:label>Puntos</flux:label>
                                <x-scrum-guide trigger="Guía" />
                            </div>

                            <flux:select wire:model="scrum_score">
                                <flux:select.option value="">Sin estimar</flux:select.option>
                                @foreach ($points as $point)
                                    <flux:select.option value="{{ $point->value }}">
                                        {{ $point->value }} · {{ $point->label() }}
                                    </flux:select.option>
                                @endforeach
                            </flux:select>

                            <flux:error name="scrum_score" />
                        </flux:field>

                        <flux:input
                            wire:model="estimated_time_minutes"
                            type="number"
                            min="1"
                            label="Estimado (min)"
                            placeholder="120"
                        />

                        <flux:select wire:model="assigned_to" label="Responsable">
                            <flux:select.option value="">Sin asignar</flux:select.option>
                            @foreach ($this->members as $member)
                                <flux:select.option value="{{ $member->id }}">{{ $member->name }}</flux:select.option>
                            @endforeach
                        </flux:select>
                    </div>

                    <flux:textarea
                        wire:model="socialization_notes"
                        label="Notas para socializar"
                        rows="3"
                        placeholder="Qué se hizo en esta subtarea. Se copia a Jira al cerrar el ticket."
                    />
                </div>

                <div class="flex justify-end gap-2">
                    <flux:modal.close>
                        <flux:button variant="ghost" type="button">Cancelar</flux:button>
                    </flux:modal.close>

                    <flux:button variant="primary" type="submit">
                        {{ $editingId ? 'Guardar' : 'Agregar' }}
                    </flux:button>
                </div>
            </form>
        </flux:modal>
    @endif
</div>
