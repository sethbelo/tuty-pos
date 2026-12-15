@props(['ticket', 'compact' => false])
@php
    /** @var \App\Models\KitchenTicket $ticket */
    $urgency = $ticket->urgency();
@endphp
{{-- Carte d'un bon de cuisine : couleur du statut, cadre orange ou rouge selon l'attente. --}}
<article {{ $attributes->class([
    'relative overflow-hidden rounded-xl border',
    $ticket->status->cardClasses(),
    'border-zinc-200 dark:border-zinc-700' => $urgency === 'ok',
    'border-orange-400 ring-1 ring-orange-400' => $urgency === 'warn',
    'border-red-500 ring-2 ring-red-500' => $urgency === 'late',
]) }} aria-label="{{ $ticket->reference() }}, {{ $ticket->status->label() }}">
    <span class="absolute inset-y-0 start-0 w-1.5 {{ $ticket->status->dotClass() }}"></span>
    <div @class(['space-y-2 ps-4 pe-3', 'py-2.5' => $compact, 'py-3' => ! $compact])>
        <header class="flex items-start justify-between gap-2">
            <div class="min-w-0">
                <div class="flex items-center gap-2">
                    <span @class(['font-bold text-zinc-900 dark:text-white', 'text-sm' => $compact, 'text-lg' => ! $compact])>{{ $ticket->destination() }}</span>
                </div>
                <div class="truncate text-xs text-zinc-500">
                    {{ $ticket->reference() }} · {{ $ticket->order?->reference() }} · {{ $ticket->waiter?->name ?? '—' }}
                </div>
            </div>
            <div class="shrink-0 text-end">
                <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $ticket->status->badgeClasses() }}">
                    <span class="size-1.5 rounded-full {{ $ticket->status->dotClass() }}"></span>{{ $ticket->status->shortLabel() }}
                </span>
                <div @class([
                    'mt-1 font-mono text-xs tabular-nums',
                    'text-zinc-500' => $urgency === 'ok',
                    'font-semibold text-orange-600' => $urgency === 'warn',
                    'font-bold text-red-600' => $urgency === 'late',
                ])>{{ $ticket->created_at->format('H:i') }} · {{ $ticket->waitMinutes() }} min</div>
            </div>
        </header>

        <ul @class(['space-y-0.5', 'text-sm' => $compact, 'text-base' => ! $compact])>
            @foreach ($ticket->items as $line)
                <li class="flex gap-2">
                    <span class="w-8 shrink-0 font-bold tabular-nums">{{ qty($line->quantity) }}×</span>
                    <span class="min-w-0">
                        <span class="font-medium text-zinc-800 dark:text-zinc-100">{{ $line->name }}</span>
                        @if ($line->notes)<span class="block text-xs font-semibold italic text-orange-700 dark:text-orange-300">↳ {{ $line->notes }}</span>@endif
                    </span>
                </li>
            @endforeach
        </ul>

        @if ($ticket->note)
            <p class="rounded-md bg-white/70 px-2 py-1 text-xs italic text-zinc-700 dark:bg-black/20 dark:text-zinc-200">Note : {{ $ticket->note }}</p>
        @endif
        @if ($ticket->reject_reason)
            <p class="text-xs font-medium text-red-700 dark:text-red-300">Motif : {{ $ticket->reject_reason }}</p>
        @endif

        @if (! $slot->isEmpty())
            <footer class="flex flex-wrap items-center justify-end gap-2 pt-1">{{ $slot }}</footer>
        @endif
    </div>
</article>
