{{-- Légende du code couleur des bons de cuisine (statut + retard). --}}
<div {{ $attributes->class('flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-zinc-500') }} aria-label="Légende des couleurs">
    @foreach (\App\Enums\KitchenStatus::cases() as $status)
        <span class="flex items-center gap-1.5"><span class="size-2.5 rounded-full {{ $status->dotClass() }}"></span>{{ $status->shortLabel() }}</span>
    @endforeach
    <span class="flex items-center gap-1.5"><span class="size-2.5 rounded-sm ring-2 ring-orange-400"></span>+{{ \App\Models\KitchenTicket::WARN_AFTER }} min</span>
    <span class="flex items-center gap-1.5"><span class="size-2.5 rounded-sm ring-2 ring-red-500"></span>+{{ \App\Models\KitchenTicket::LATE_AFTER }} min</span>
</div>
