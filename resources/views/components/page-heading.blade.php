@props(['title', 'subtitle' => null])

<div class="flex flex-wrap items-start justify-between gap-4">
    <div class="space-y-1">
        <flux:heading size="xl">{{ $title }}</flux:heading>

        @if ($subtitle)
            <flux:subheading>{{ $subtitle }}</flux:subheading>
        @endif
    </div>

    @if (isset($actions))
        <div class="flex flex-wrap items-center gap-2">
            {{ $actions }}
        </div>
    @endif
</div>
