@props(['label' => 'Enregistrer', 'target' => null])
<div {{ $attributes->class('flex flex-wrap items-center justify-end gap-3 border-t border-zinc-100 pt-5 dark:border-zinc-700') }}>
    {{ $slot }}
    <flux:button type="submit" variant="primary" icon="papi-check">{{ $label }}</flux:button>
</div>
