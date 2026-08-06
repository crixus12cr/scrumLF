<div class="space-y-6">
    <x-page-heading title="Equipo" subtitle="Miembros con acceso al tablero.">
        <x-slot:actions>
            @if (! $showForm)
                <flux:button variant="primary" icon="user-plus" wire:click="create">Agregar miembro</flux:button>
            @endif
        </x-slot:actions>
    </x-page-heading>

    @if (session('status'))
        <flux:callout variant="success" icon="check-circle" heading="{{ session('status') }}" />
    @endif

    @if ($showForm)
        <form wire:submit="save" class="space-y-4 rounded-xl border border-zinc-200 p-6 dark:border-zinc-700">
            <flux:heading size="lg">Nuevo miembro</flux:heading>

            <div class="grid gap-4 sm:grid-cols-2">
                <flux:input wire:model="name" label="Nombre" required autofocus />
                <flux:input wire:model="email" label="Correo" type="email" required />
            </div>

            <flux:input wire:model="password" label="Contraseña" type="password" viewable required />

            <flux:switch wire:model="is_admin" label="Ingeniero principal" description="Puede crear tickets, asignarlos y administrar el equipo." />

            <div class="flex justify-end gap-2">
                <flux:button variant="ghost" type="button" wire:click="$set('showForm', false)">Cancelar</flux:button>
                <flux:button variant="primary" type="submit">Crear miembro</flux:button>
            </div>
        </form>
    @endif

    <div class="divide-y divide-zinc-200 rounded-xl border border-zinc-200 dark:divide-zinc-700 dark:border-zinc-700">
        @foreach ($this->members as $member)
            <div class="flex flex-wrap items-center gap-4 p-4" wire:key="member-{{ $member->id }}">
                <flux:avatar :name="$member->name" circle />

                <div class="min-w-0 flex-1">
                    <flux:heading class="truncate">{{ $member->name }}</flux:heading>
                    <flux:text size="sm" class="truncate text-zinc-500 dark:text-zinc-400">{{ $member->email }}</flux:text>
                </div>

                <div class="flex items-center gap-2">
                    <flux:badge size="sm" color="zinc">{{ $member->tickets_assigned_count }} tickets</flux:badge>
                    <flux:badge size="sm" color="zinc">{{ $member->subtasks_assigned_count }} subtareas</flux:badge>

                    @if ($member->is_admin)
                        <flux:badge size="sm" color="violet" icon="shield-check">Ingeniero principal</flux:badge>
                    @endif
                </div>

                @if ($member->id !== auth()->id())
                    <flux:button
                        size="sm"
                        variant="ghost"
                        wire:click="toggleAdmin({{ $member->id }})"
                        wire:confirm="¿Cambiar el rol de {{ $member->name }}?"
                    >
                        {{ $member->is_admin ? 'Quitar rol' : 'Hacer principal' }}
                    </flux:button>
                @endif
            </div>
        @endforeach
    </div>
</div>
