<flux:radio.group
    x-data
    x-model="$flux.appearance"
    variant="segmented"
    size="sm"
    aria-label="{{ __('Tema') }}"
>
    <flux:radio value="light" icon="sun" :label="__('Claro')" />
    <flux:radio value="dark" icon="moon" :label="__('Oscuro')" />
    <flux:radio value="system" icon="computer-desktop" :label="__('Sistema')" />
</flux:radio.group>
