<div class="space-y-6">
    @php($canEdit = auth()->user()->can('update', $ticket))

    <div class="space-y-4">
        <flux:button variant="ghost" size="sm" icon="arrow-left" :href="route('tickets.index')" wire:navigate>
            Volver al tablero
        </flux:button>

        <x-page-heading :title="$ticket->title">
            <x-slot:subtitle>
                <span class="font-mono">{{ $ticket->ticket_number }}</span>
                · Creado por {{ $ticket->createdBy->name }} {{ $ticket->created_at->diffForHumans() }}
            </x-slot:subtitle>

            <x-slot:actions>
                <flux:badge :color="$ticket->status->color()" size="lg" :icon="$ticket->status->icon()">
                    {{ $ticket->status->label() }}
                </flux:badge>

                @if ($canEdit)
                    <livewire:timer :ticket="$ticket" :key="'timer-ticket-'.$ticket->id" />

                    <flux:button variant="ghost" icon="pencil-square" :href="route('tickets.edit', $ticket)" wire:navigate>
                        Editar
                    </flux:button>
                @endif

                @can('delete', $ticket)
                    <flux:modal.trigger name="delete-ticket">
                        <flux:button variant="ghost" icon="trash" />
                    </flux:modal.trigger>
                @endcan
            </x-slot:actions>
        </x-page-heading>
    </div>

    @unless ($canEdit)
        <flux:callout variant="secondary" icon="lock-closed">
            <flux:callout.text>
                Estás viendo este ticket en modo lectura. Solo el ingeniero principal y
                {{ $ticket->assignedTo?->name ?? 'el responsable asignado' }} pueden modificarlo.
            </flux:callout.text>
        </flux:callout>
    @endunless

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <div class="space-y-3 rounded-xl border border-zinc-200 p-6 dark:border-zinc-700">
                <flux:heading size="lg">Descripción</flux:heading>

                @if ($ticket->description)
                    <flux:text class="whitespace-pre-line">{{ $ticket->description }}</flux:text>
                @else
                    <flux:text class="text-zinc-500 dark:text-zinc-400">Este ticket todavía no tiene descripción.</flux:text>
                @endif
            </div>

            <livewire:tickets.subtasks :ticket="$ticket" :key="'subtasks-'.$ticket->id" />

            <livewire:tickets.replies :ticket="$ticket" :key="'replies-'.$ticket->id" />
        </div>

        <div class="space-y-6">
            <div class="space-y-4 rounded-xl border border-zinc-200 p-6 dark:border-zinc-700">
                <flux:heading size="lg">Detalles</flux:heading>

                <flux:select wire:model.live="status" label="Estado" :disabled="! $canEdit">
                    @foreach ($statuses as $case)
                        <flux:select.option value="{{ $case->value }}">{{ $case->label() }}</flux:select.option>
                    @endforeach
                </flux:select>

                @can('assign', $ticket)
                    <flux:select wire:model.live="assigned_to" label="Responsable">
                        <flux:select.option value="">Sin asignar</flux:select.option>
                        @foreach ($this->members as $member)
                            <flux:select.option value="{{ $member->id }}">{{ $member->name }}</flux:select.option>
                        @endforeach
                    </flux:select>
                @else
                    <flux:field>
                        <flux:label>Responsable</flux:label>
                        <div class="flex items-center gap-2">
                            @if ($ticket->assignedTo)
                                <flux:avatar size="xs" :name="$ticket->assignedTo->name" circle />
                                <flux:text>{{ $ticket->assignedTo->name }}</flux:text>
                            @else
                                <flux:text class="text-zinc-500 dark:text-zinc-400">Sin asignar</flux:text>
                            @endif
                        </div>
                    </flux:field>
                @endcan

                <flux:separator />

                <div class="space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <flux:text size="sm" class="text-zinc-500 dark:text-zinc-400">Puntos del ticket</flux:text>
                        @if ($ticket->scrum_score)
                            <flux:tooltip :content="$ticket->scrum_score->description()">
                                <flux:badge :color="$ticket->scrum_score->color()" class="tabular-nums">
                                    {{ $ticket->scrum_score->value }} · {{ $ticket->scrum_score->label() }}
                                </flux:badge>
                            </flux:tooltip>
                        @else
                            <flux:badge color="zinc">Sin estimar</flux:badge>
                        @endif
                    </div>

                    <div class="flex items-center justify-between gap-2">
                        <flux:text size="sm" class="text-zinc-500 dark:text-zinc-400">Puntos en subtareas</flux:text>
                        <flux:text class="tabular-nums">{{ $ticket->subtask_points }} pts</flux:text>
                    </div>

                    <flux:separator />

                    <div class="flex items-center justify-between gap-2">
                        <flux:text size="sm" class="text-zinc-500 dark:text-zinc-400">Estimado del ticket</flux:text>
                        <flux:text class="tabular-nums">
                            {{ $ticket->estimated_time_minutes ? App\Models\TimeLog::formatSeconds($ticket->estimated_time_minutes * 60) : 'Sin estimar' }}
                        </flux:text>
                    </div>

                    <div class="flex items-center justify-between gap-2">
                        <flux:text size="sm" class="text-zinc-500 dark:text-zinc-400">Estimado en subtareas</flux:text>
                        <flux:text class="tabular-nums">
                            {{ App\Models\TimeLog::formatSeconds($ticket->subtasks_estimated_minutes * 60) }}
                        </flux:text>
                    </div>

                    <div class="flex items-center justify-between gap-2">
                        <flux:text size="sm" class="text-zinc-500 dark:text-zinc-400">Tiempo real</flux:text>
                        @php($estimatedSeconds = ($ticket->estimated_time_minutes + $ticket->subtasks_estimated_minutes) * 60)
                        <flux:badge
                            size="sm"
                            :color="$estimatedSeconds > 0 && $ticket->total_tracked_seconds > $estimatedSeconds ? 'amber' : 'green'"
                            class="tabular-nums"
                        >
                            {{ App\Models\TimeLog::formatSeconds($ticket->total_tracked_seconds) }}
                        </flux:badge>
                    </div>

                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <flux:text size="sm" class="text-zinc-500 dark:text-zinc-400">Avance</flux:text>
                            <flux:text class="tabular-nums">{{ $ticket->progress }}%</flux:text>
                        </div>
                        <div class="h-1.5 w-full overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-800">
                            <div class="h-full rounded-full bg-green-500 transition-all" style="width: {{ $ticket->progress }}%"></div>
                        </div>
                    </div>

                    @if ($ticket->jira_link)
                        <flux:separator />
                        <flux:link :href="$ticket->jira_link" target="_blank" class="flex items-center gap-1.5 text-sm">
                            <flux:icon.arrow-top-right-on-square variant="micro" />
                            Ver en Jira
                        </flux:link>
                    @endif
                </div>
            </div>

            <div class="space-y-4 rounded-xl border border-zinc-200 p-6 dark:border-zinc-700">
                @php($clientSummary = $ticket->generateClientSummary())
                @php($socializationText = $ticket->generateSocializationText())

                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <flux:heading size="lg">Resumen del ticket</flux:heading>
                        <flux:subheading>Una versión limpia para el cliente y otra completa para el equipo.</flux:subheading>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <x-copy-button :text="$clientSummary" label="Copiar para el cliente" variant="filled" />
                        <x-copy-button :text="$socializationText" label="Copiar todo" />
                    </div>
                </div>

                @if ($canEdit)
                    <form wire:submit="saveSummary" class="space-y-4">
                        <flux:textarea wire:model="socialization_result" label="Resultado" rows="3" placeholder="¿Qué se logró?" />
                        <flux:textarea wire:model="socialization_decisions" label="Decisiones" rows="3" placeholder="¿Qué se decidió y por qué?" />
                        <flux:textarea wire:model="socialization_observations" label="Observaciones" rows="3" placeholder="Pendientes, riesgos o notas." />

                        <div class="flex items-center gap-3">
                            <flux:button variant="primary" size="sm" type="submit">Guardar resumen</flux:button>

                            <x-action-message class="me-3" on="summary-saved">Guardado.</x-action-message>
                        </div>
                    </form>
                @elseif ($ticket->has_summary)
                    <div class="space-y-3">
                        @foreach (['Resultado' => $ticket->socialization_result, 'Decisiones' => $ticket->socialization_decisions, 'Observaciones' => $ticket->socialization_observations] as $label => $value)
                            @if (filled($value))
                                <div class="space-y-1">
                                    <flux:text size="sm" class="font-medium">{{ $label }}</flux:text>
                                    <flux:text size="sm" class="whitespace-pre-line text-zinc-500 dark:text-zinc-400">{{ $value }}</flux:text>
                                </div>
                            @endif
                        @endforeach
                    </div>
                @else
                    <flux:text class="text-zinc-500 dark:text-zinc-400">Todavía no hay resumen.</flux:text>
                @endif

                <flux:separator />

                <div class="space-y-2">
                    <flux:text size="sm" class="font-medium">Lo que se copia para el cliente</flux:text>

                    <pre class="max-h-64 overflow-auto rounded-lg border border-zinc-200 bg-zinc-50 p-3 font-mono text-xs whitespace-pre-wrap text-zinc-600 dark:border-zinc-700 dark:bg-zinc-800/50 dark:text-zinc-300">{{ $clientSummary }}</pre>

                    <details>
                        <summary class="cursor-pointer text-sm text-zinc-500 hover:text-zinc-700 dark:text-zinc-400 dark:hover:text-zinc-200">
                            Ver la versión completa para el equipo
                        </summary>

                        <pre class="mt-2 max-h-64 overflow-auto rounded-lg border border-zinc-200 bg-zinc-50 p-3 font-mono text-xs whitespace-pre-wrap text-zinc-600 dark:border-zinc-700 dark:bg-zinc-800/50 dark:text-zinc-300">{{ $socializationText }}</pre>
                    </details>
                </div>
            </div>
        </div>
    </div>

    @can('delete', $ticket)
        <flux:modal name="delete-ticket" class="md:w-96">
            <div class="space-y-6">
                <div>
                    <flux:heading size="lg">¿Eliminar el ticket?</flux:heading>
                    <flux:subheading>
                        Se borrarán también sus subtareas y respuestas. Esta acción no se puede deshacer.
                    </flux:subheading>
                </div>

                <div class="flex justify-end gap-2">
                    <flux:modal.close>
                        <flux:button variant="ghost">Cancelar</flux:button>
                    </flux:modal.close>

                    <flux:button variant="danger" wire:click="delete">Eliminar</flux:button>
                </div>
            </div>
        </flux:modal>
    @endcan
</div>
