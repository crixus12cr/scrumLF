<div class="mx-auto w-full max-w-3xl space-y-6">
    <x-page-heading
        :title="$ticket ? 'Editar ticket' : 'Nuevo ticket'"
        :subtitle="$ticket?->ticket_number ?? 'El número se asigna automáticamente al guardar.'"
    >
        <x-slot:actions>
            <flux:button variant="ghost" icon="arrow-left" :href="$ticket ? route('tickets.show', $ticket) : route('tickets.index')" wire:navigate>
                Cancelar
            </flux:button>
        </x-slot:actions>
    </x-page-heading>

    <form wire:submit="save" class="space-y-6 rounded-xl border border-zinc-200 p-6 dark:border-zinc-700">
        <flux:input wire:model="title" label="Título" placeholder="Resumen corto de lo que hay que hacer" required autofocus />

        <flux:textarea
            wire:model="description"
            label="Descripción"
            placeholder="Contexto, criterios de aceptación y todo lo que el equipo necesite saber."
            rows="6"
        />

        <flux:input wire:model="jira_link" label="Enlace a Jira" type="url" placeholder="https://..." />

        <div class="grid gap-6 sm:grid-cols-2">
            <flux:select wire:model="status" label="Estado">
                @foreach ($statuses as $case)
                    <flux:select.option value="{{ $case->value }}">{{ $case->label() }}</flux:select.option>
                @endforeach
            </flux:select>

            <flux:field>
                <div class="flex items-center justify-between">
                    <flux:label>Puntos Scrum</flux:label>
                    <x-scrum-guide trigger="¿Qué significan?" />
                </div>

                <flux:select wire:model.live="scrum_score">
                    <flux:select.option value="">Sin estimar</flux:select.option>
                    @foreach ($points as $point)
                        <flux:select.option value="{{ $point->value }}">
                            {{ $point->value }} · {{ $point->label() }}
                        </flux:select.option>
                    @endforeach
                </flux:select>

                @if ($scrum_score && $selected = App\Enums\ScrumPoint::tryFrom($scrum_score))
                    <flux:description>{{ $selected->description() }}</flux:description>
                @endif

                <flux:error name="scrum_score" />
            </flux:field>
        </div>

        <flux:input
            wire:model="estimated_time_minutes"
            type="number"
            min="1"
            label="Tiempo estimado (minutos)"
            placeholder="240"
            description="Estimación propia del ticket. Las subtareas se estiman aparte."
        />

        @can('assign', $ticket ?? new App\Models\Ticket)
            <flux:select wire:model="assigned_to" label="Responsable">
                <flux:select.option value="">Sin asignar</flux:select.option>
                @foreach ($this->members as $member)
                    <flux:select.option value="{{ $member->id }}">{{ $member->name }}</flux:select.option>
                @endforeach
            </flux:select>
        @endcan

        <div class="flex justify-end gap-2">
            <flux:button variant="primary" type="submit">
                {{ $ticket ? 'Guardar cambios' : 'Crear ticket' }}
            </flux:button>
        </div>
    </form>
</div>
