<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-white dark:bg-zinc-800">
        <flux:sidebar sticky collapsible="mobile" class="border-e border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900">
            {{-- Header --}}
            <flux:sidebar.header>
                <x-app-logo :sidebar="true" href="{{ route('dashboard') }}" wire:navigate />
                <flux:sidebar.collapse class="lg:hidden" />
            </flux:sidebar.header>

            {{-- Navigation --}}
            <flux:sidebar.nav>
                {{-- Dashboard --}}
                <flux:sidebar.group class="grid">
                    <flux:sidebar.item 
                        icon="home" 
                        :href="route('dashboard')" 
                        :current="request()->routeIs('dashboard')" 
                        wire:navigate>
                        Dashboard
                    </flux:sidebar.item>
                </flux:sidebar.group>

                {{-- Tickets --}}
                <flux:sidebar.group heading="Tickets" collapsible>
                    <flux:sidebar.item
                        icon="list-bullet"
                        :href="route('tickets.index')"
                        :current="request()->routeIs('tickets.index')"
                        wire:navigate>
                        Todos los Tickets
                    </flux:sidebar.item>

                    <flux:sidebar.item
                        icon="user"
                        :href="route('my-tickets')"
                        :current="request()->routeIs('my-tickets')"
                        wire:navigate>
                        Mis Tickets
                    </flux:sidebar.item>

                    @can('create', App\Models\Ticket::class)
                        <flux:sidebar.item
                            icon="plus-circle"
                            :href="route('tickets.create')"
                            :current="request()->routeIs('tickets.create')"
                            wire:navigate>
                            Crear Ticket
                        </flux:sidebar.item>
                    @endcan
                </flux:sidebar.group>

                {{-- Subtareas --}}
                <flux:sidebar.group heading="Subtareas" collapsible>
                    <flux:sidebar.item
                        icon="check-circle"
                        :href="route('subtasks.index')"
                        :current="request()->routeIs('subtasks.index')"
                        wire:navigate>
                        Mis Subtareas
                    </flux:sidebar.item>
                </flux:sidebar.group>

                {{-- Usuarios (Solo Jefe) --}}
                @can('viewAny', App\Models\User::class)
                    <flux:sidebar.group heading="Administración" collapsible>
                        <flux:sidebar.item
                            icon="users"
                            :href="route('users.index')"
                            :current="request()->routeIs('users.index')"
                            wire:navigate>
                            Equipo
                        </flux:sidebar.item>
                    </flux:sidebar.group>
                @endcan

            </flux:sidebar.nav>
        </flux:sidebar>

        <flux:header sticky class="border-b border-zinc-200 bg-white/75 backdrop-blur-sm dark:border-zinc-700 dark:bg-zinc-900/75">
            <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />

            <flux:spacer />

            <x-appearance-toggle />

            <flux:separator vertical class="mx-3 my-2" />

            <x-user-menu />
        </flux:header>

        {{ $slot }}

        @fluxScripts
    </body>
</html>