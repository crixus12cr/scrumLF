@props([
    'text',
    'label' => 'Copiar',
    'variant' => 'ghost',
])

<div
    x-data="{
        text: @js($text),
        copied: false,
        async copy() {
            try {
                if (navigator.clipboard && window.isSecureContext) {
                    await navigator.clipboard.writeText(this.text);
                } else {
                    this.copyWithSelection();
                }
            } catch (error) {
                this.copyWithSelection();
            }

            this.copied = true;
            setTimeout(() => (this.copied = false), 2000);
        },
        copyWithSelection() {
            const field = document.createElement('textarea');

            field.value = this.text;
            field.setAttribute('readonly', '');
            field.style.position = 'fixed';
            field.style.top = '0';
            field.style.opacity = '0';

            document.body.appendChild(field);
            field.select();
            document.execCommand('copy');
            field.remove();
        },
    }"
    class="relative z-10"
>
    <flux:button type="button" size="xs" :variant="$variant" icon="clipboard-document" x-on:click="copy()">
        <span x-show="! copied">{{ $label }}</span>
        <span x-show="copied" x-cloak>¡Copiado!</span>
    </flux:button>
</div>
