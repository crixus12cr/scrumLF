@props([
    'text',
    'label' => 'Copiar',
    'variant' => 'ghost',
])

<div x-data="{ copied: false }" class="relative z-10">
    <flux:button
        size="xs"
        :variant="$variant"
        icon="clipboard-document"
        x-on:click="
            navigator.clipboard.writeText(@js($text));
            copied = true;
            setTimeout(() => copied = false, 2000);
        "
    >
        <span x-show="! copied">{{ $label }}</span>
        <span x-show="copied" x-cloak>¡Copiado!</span>
    </flux:button>
</div>
