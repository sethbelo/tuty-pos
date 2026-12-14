@props(['label', 'value', 'icon' => null, 'hint' => null, 'accent' => false])
<div {{ $attributes->class(['rounded-xl border p-4', 'border-brand-200 bg-brand-50 dark:border-brand-800 dark:bg-brand-900/30' => $accent, 'border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900' => ! $accent]) }}>
    <div class="flex items-center justify-between gap-2">
        <flux:text class="text-sm">{{ $label }}</flux:text>
        @if ($icon)
            <flux:icon :name="$icon" variant="mini" @class(['text-brand-600' => $accent, 'text-zinc-400' => ! $accent]) />
        @endif
    </div>
    <div class="mt-1 text-2xl font-bold tracking-tight text-zinc-900 dark:text-white">{{ $value }}</div>
    @if ($hint)
        <div class="mt-1 text-xs text-zinc-500">{{ $hint }}</div>
    @endif
</div>
