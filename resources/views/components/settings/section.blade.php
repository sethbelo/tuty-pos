@props(['icon', 'title', 'description' => null])
<section {{ $attributes->class('grid gap-5 border-b border-zinc-100 pb-8 last-of-type:border-0 last-of-type:pb-0 @3xl:grid-cols-[14rem_minmax(0,1fr)] dark:border-zinc-700') }}>
    <div class="flex items-start gap-3">
        <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-zinc-100 text-[var(--color-accent-content)] dark:bg-zinc-800">
            <flux:icon :name="$icon" class="size-5" />
        </span>
        <div class="min-w-0">
            <flux:heading>{{ $title }}</flux:heading>
            @if ($description)<flux:text size="sm" class="mt-1">{{ $description }}</flux:text>@endif
        </div>
    </div>
    <div class="@container min-w-0 space-y-5">{{ $slot }}</div>
</section>
