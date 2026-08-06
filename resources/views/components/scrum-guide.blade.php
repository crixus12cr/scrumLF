@props(['trigger' => 'Guía de puntos'])

<flux:modal.trigger name="scrum-guide">
    <flux:button variant="ghost" size="sm" icon="question-mark-circle">{{ $trigger }}</flux:button>
</flux:modal.trigger>

<flux:modal name="scrum-guide" class="md:w-[36rem]">
    <div class="space-y-6">
        <div>
            <flux:heading size="lg">Escala de puntos Scrum</flux:heading>
            <flux:subheading>
                Los puntos miden esfuerzo y complejidad, no horas exactas. Se usa la serie de Fibonacci
                porque mientras más grande es la tarea, menos precisa es la estimación.
            </flux:subheading>
        </div>

        <div class="space-y-2">
            @foreach (\App\Enums\ScrumPoint::cases() as $point)
                <div class="flex gap-3 rounded-lg border border-zinc-200 p-3 dark:border-zinc-700">
                    <flux:badge :color="$point->color()" size="lg" class="h-fit shrink-0 tabular-nums">
                        {{ $point->value }}
                    </flux:badge>

                    <div class="min-w-0 space-y-1">
                        <div class="flex flex-wrap items-baseline gap-2">
                            <flux:heading size="sm">{{ $point->label() }}</flux:heading>
                            <flux:text size="sm" class="text-zinc-500 dark:text-zinc-400">
                                · {{ $point->effort() }}
                            </flux:text>
                        </div>
                        <flux:text size="sm">{{ $point->description() }}</flux:text>
                    </div>
                </div>
            @endforeach
        </div>

        <flux:callout icon="light-bulb" variant="secondary">
            <flux:callout.text>
                Si una tarea llega a 13 o 21 puntos, divídela en subtareas más pequeñas antes de comprometerla en el sprint.
            </flux:callout.text>
        </flux:callout>
    </div>
</flux:modal>
