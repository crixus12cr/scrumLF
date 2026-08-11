{{-- Reads the theme already applied, so "system" starts on the right side too. --}}
<div
    x-data="{ dark: document.documentElement.classList.contains('dark') }"
    x-init="$watch('dark', value => $flux.appearance = value ? 'dark' : 'light')"
    class="flex items-center gap-2"
>
    <flux:icon.sun variant="micro" class="text-zinc-400 dark:text-zinc-600" />

    <flux:tooltip content="{{ __('Modo oscuro') }}">
        <flux:switch x-model="dark" :aria-label="__('Modo oscuro')" />
    </flux:tooltip>

    <flux:icon.moon variant="micro" class="text-zinc-300 dark:text-zinc-400" />
</div>
