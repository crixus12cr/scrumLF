<div class="relative z-10 flex items-center gap-2">
    <div
        wire:key="clock-{{ $running ? 'run' : 'idle' }}-{{ $elapsedSeconds }}"
        x-data="{
            base: {{ $elapsedSeconds }},
            running: @js($running),
            ticks: 0,
            interval: null,
            init() {
                if (this.running) {
                    this.interval = setInterval(() => this.ticks++, 1000);
                }
            },
            destroy() {
                clearInterval(this.interval);
            },
            get label() {
                const total = this.base + (this.running ? this.ticks : 0);
                const pad = (value) => String(value).padStart(2, '0');

                return pad(Math.floor(total / 3600)) + ':' + pad(Math.floor((total % 3600) / 60)) + ':' + pad(total % 60);
            },
        }"
        class="flex items-center gap-1.5"
    >
        @if ($running)
            <span class="size-2 shrink-0 animate-pulse rounded-full bg-green-500"></span>
        @endif

        <flux:text
            size="sm"
            class="font-mono tabular-nums {{ $running ? 'text-green-600 dark:text-green-400' : 'text-zinc-500 dark:text-zinc-400' }}"
        >
            <span x-text="label">{{ $elapsedLabel }}</span>
        </flux:text>
    </div>

    <div class="flex items-center gap-1">
        @if ($running)
            <flux:tooltip content="Pausar">
                <flux:button size="xs" variant="ghost" icon="pause" wire:click="pause">
                    @unless ($compact) Pausar @endunless
                </flux:button>
            </flux:tooltip>

            <flux:tooltip content="Terminar y marcar como hecho">
                <flux:button size="xs" variant="ghost" icon="stop" wire:click="finish">
                    @unless ($compact) Terminar @endunless
                </flux:button>
            </flux:tooltip>
        @else
            <flux:tooltip :content="$wasStarted ? 'Reanudar' : 'Empezar'">
                <flux:button size="xs" variant="primary" icon="play" wire:click="start">
                    @unless ($compact) {{ $wasStarted ? 'Reanudar' : 'Empezar' }} @endunless
                </flux:button>
            </flux:tooltip>

            @if ($wasStarted)
                <flux:tooltip content="Terminar y marcar como hecho">
                    <flux:button size="xs" variant="ghost" icon="stop" wire:click="finish">
                        @unless ($compact) Terminar @endunless
                    </flux:button>
                </flux:tooltip>
            @endif
        @endif
    </div>
</div>
