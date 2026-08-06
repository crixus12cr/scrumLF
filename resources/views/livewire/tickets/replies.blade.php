<div class="space-y-4 rounded-xl border border-zinc-200 p-6 dark:border-zinc-700">
    @php($canReply = auth()->user()->can('update', $ticket))

    <div>
        <flux:heading size="lg">Respuestas</flux:heading>
        <flux:subheading>
            {{ $this->replies->count() }} {{ Str::plural('mensaje', $this->replies->count()) }} en este ticket.
        </flux:subheading>
    </div>

    @if ($this->replies->isEmpty())
        <flux:text class="text-zinc-500 dark:text-zinc-400">Todavía no hay respuestas.</flux:text>
    @else
        <div class="space-y-4">
            @foreach ($this->replies as $reply)
                <div class="flex gap-3" wire:key="reply-{{ $reply->id }}">
                    <flux:avatar size="sm" :name="$reply->user->name" circle class="shrink-0" />

                    <div class="min-w-0 flex-1 space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <flux:heading size="sm">{{ $reply->user->name }}</flux:heading>
                            <flux:text size="sm" class="text-zinc-500 dark:text-zinc-400">
                                {{ $reply->created_at->diffForHumans() }}
                            </flux:text>

                            @if ($reply->user_id === auth()->id() || auth()->user()->isAdmin())
                                <flux:button
                                    size="xs"
                                    variant="ghost"
                                    icon="trash"
                                    wire:click="delete({{ $reply->id }})"
                                    wire:confirm="¿Eliminar esta respuesta?"
                                    class="ms-auto"
                                />
                            @endif
                        </div>

                        <flux:text class="whitespace-pre-line rounded-lg bg-zinc-50 px-3 py-2 dark:bg-zinc-800/50">
                            {{ $reply->content }}
                        </flux:text>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    @if ($canReply)
        <flux:separator />

        <form wire:submit="save" class="space-y-3">
            <flux:textarea
                wire:model="content"
                rows="3"
                placeholder="Escribe una respuesta para el equipo..."
                label="Nueva respuesta"
            />

            <div class="flex justify-end">
                <flux:button size="sm" variant="primary" type="submit" icon="paper-airplane">Responder</flux:button>
            </div>
        </form>
    @endif
</div>
