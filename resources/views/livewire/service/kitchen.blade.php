@php use App\Enums\KitchenStatus; $board = $this->board; @endphp
<div
    class="flex min-h-dvh flex-col lg:h-dvh"
    wire:poll.5s.visible
    x-data="{
        check(ids) {
            const news = window.TutyService.fresh('tuty.kitchen.{{ auth()->user()->establishment_id }}', ids);
            if (news.length) {
                window.TutyService.beep(2);
                window.TutyService.notify('Nouveau bon en cuisine', news.length > 1 ? news.length + ' bons à valider.' : 'Un bon attend votre validation.', 'tuty-kitchen');
            }
        },
    }"
    x-init="check(@js($pendingIds)); $wire.$watch('pendingIds', ids => check(ids))"
>
    <x-service-header title="Cuisine" push="kitchen">
        <div class="hidden items-center gap-1 rounded-lg bg-zinc-100 p-1 sm:flex dark:bg-zinc-800" role="tablist" aria-label="Vue">
            @foreach (['board' => 'En cours', 'history' => 'Historique'] as $key => $label)
                <button type="button" role="tab" aria-selected="{{ $view === $key ? 'true' : 'false' }}" wire:click="show('{{ $key }}')"
                    @class(['rounded-md px-3 py-1 text-sm font-medium', 'bg-white text-zinc-900 shadow-sm dark:bg-zinc-600 dark:text-white' => $view === $key, 'text-zinc-500' => $view !== $key])>{{ $label }}</button>
            @endforeach
        </div>
        <div class="font-mono text-lg font-semibold tabular-nums text-zinc-900 dark:text-white" x-data="{ t: '' }" x-init="const f = () => t = new Date().toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' }); f(); setInterval(f, 15000)" x-text="t"></div>
    </x-service-header>

    <div class="flex items-center gap-2 border-b border-zinc-200 bg-white px-4 py-2 sm:hidden dark:border-zinc-700 dark:bg-zinc-950">
        @foreach (['board' => 'En cours', 'history' => 'Historique'] as $key => $label)
            <flux:button size="sm" :variant="$view === $key ? 'primary' : 'ghost'" wire:click="show('{{ $key }}')">{{ $label }}</flux:button>
        @endforeach
    </div>

    @if ($view === 'board')
        <div class="flex shrink-0 flex-wrap items-center justify-between gap-2 px-4 pt-3">
            <x-kitchen-legend />
            <flux:text size="sm">Mise à jour automatique toutes les 5 secondes.</flux:text>
        </div>
        <div class="grid min-h-0 flex-1 gap-4 overflow-y-auto p-4 md:grid-cols-3 md:overflow-hidden">
            @foreach ([
                'pending' => [KitchenStatus::Pending, 'À valider'],
                'preparing' => [KitchenStatus::Preparing, 'En préparation'],
                'ready' => [KitchenStatus::Ready, 'Prêtes à servir'],
            ] as $key => [$status, $title])
                <section class="flex min-h-0 flex-col rounded-2xl bg-zinc-100/80 dark:bg-zinc-800/60" aria-label="{{ $title }}">
                    <header class="flex items-center justify-between gap-2 px-3 py-2.5">
                        <h2 class="flex items-center gap-2 font-semibold text-zinc-900 dark:text-white">
                            <span class="size-3 rounded-full {{ $status->dotClass() }}"></span>{{ $title }}
                        </h2>
                        <span class="rounded-full px-2 text-sm font-bold {{ $status->badgeClasses() }}">{{ $board[$key]->count() }}</span>
                    </header>
                    <div class="min-h-0 flex-1 space-y-3 overflow-y-auto px-3 pb-3">
                        @forelse ($board[$key] as $ticket)
                            <x-kitchen-ticket-card :ticket="$ticket" wire:key="k-{{ $ticket->id }}">
                                @if ($status === KitchenStatus::Pending)
                                    <flux:button size="sm" variant="ghost" icon="papi-cross" wire:click="startReject({{ $ticket->id }})">Refuser</flux:button>
                                    <flux:button size="sm" wire:click="ready({{ $ticket->id }})">Prête</flux:button>
                                    <flux:button size="sm" variant="primary" icon="papi-check" wire:click="accept({{ $ticket->id }})">Valider</flux:button>
                                @elseif ($status === KitchenStatus::Preparing)
                                    <flux:button size="sm" variant="ghost" icon="papi-cross" wire:click="startReject({{ $ticket->id }})">Refuser</flux:button>
                                    <flux:button size="sm" variant="primary" icon="bell" wire:click="ready({{ $ticket->id }})">Prête · prévenir</flux:button>
                                @else
                                    <span class="me-auto text-xs text-zinc-500">Prête à {{ $ticket->ready_at?->format('H:i') }}</span>
                                    <flux:button size="sm" icon="papi-check" wire:click="served({{ $ticket->id }})">Récupérée</flux:button>
                                @endif
                            </x-kitchen-ticket-card>
                        @empty
                            <p class="py-8 text-center text-sm text-zinc-400">Aucun bon.</p>
                        @endforelse
                    </div>
                </section>
            @endforeach
        </div>
    @else
        <div class="min-h-0 flex-1 space-y-4 overflow-y-auto p-4">
            <div class="flex flex-wrap items-end gap-3">
                <flux:input type="date" wire:model.live="date" label="Journée" max="{{ today()->format('Y-m-d') }}" class="max-w-44" />
                <flux:select wire:model.live="waiterId" label="Serveur·se" class="max-w-56">
                    <flux:select.option value="">Tout le personnel</flux:select.option>
                    @foreach ($this->waiters as $w)<flux:select.option :value="$w->id">{{ $w->name }}</flux:select.option>@endforeach
                </flux:select>
            </div>
            @php $stats = $this->stats; @endphp
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-5">
                @foreach ([['Bons', $stats['total']], ['Servis', $stats['served']], ['Refusés', $stats['rejected']], ['Temps moyen', $stats['avg'] !== null ? $stats['avg'].' min' : '—'], ['En retard (+'.\App\Models\KitchenTicket::LATE_AFTER.' min)', $stats['late']]] as [$label, $value])
                    <div class="rounded-xl border border-zinc-200 bg-white p-3 dark:border-zinc-700 dark:bg-zinc-900">
                        <div class="text-xs text-zinc-500">{{ $label }}</div>
                        <div class="text-xl font-bold text-zinc-900 dark:text-white">{{ $value }}</div>
                    </div>
                @endforeach
            </div>
            <flux:table>
                <flux:table.columns>
                    <flux:table.column>Bon</flux:table.column>
                    <flux:table.column>Table</flux:table.column>
                    <flux:table.column>Serveur·se</flux:table.column>
                    <flux:table.column>Articles</flux:table.column>
                    <flux:table.column>Envoyé</flux:table.column>
                    <flux:table.column>Validé</flux:table.column>
                    <flux:table.column>Prêt</flux:table.column>
                    <flux:table.column>Servi</flux:table.column>
                    <flux:table.column>Statut</flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @forelse ($this->history as $t)
                        <flux:table.row :key="$t->id">
                            <flux:table.cell class="font-medium">{{ $t->reference() }}<div class="text-xs text-zinc-500">{{ $t->order?->reference() }}</div></flux:table.cell>
                            <flux:table.cell>{{ $t->destination() }}</flux:table.cell>
                            <flux:table.cell>{{ $t->waiter?->name ?? '—' }}</flux:table.cell>
                            <flux:table.cell class="max-w-64 whitespace-normal text-sm">{{ $t->items->map(fn ($i) => qty($i->quantity).'× '.$i->name)->join(', ') }}</flux:table.cell>
                            <flux:table.cell class="tabular-nums">{{ $t->created_at->format('H:i') }}</flux:table.cell>
                            <flux:table.cell class="tabular-nums">{{ $t->accepted_at?->format('H:i') ?? '—' }}</flux:table.cell>
                            <flux:table.cell class="tabular-nums">
                                @if ($t->ready_at)
                                    @php $mins = (int) $t->created_at->diffInMinutes($t->ready_at); @endphp
                                    {{ $t->ready_at->format('H:i') }}
                                    <span @class(['text-xs', 'text-zinc-500' => $mins < \App\Models\KitchenTicket::WARN_AFTER, 'font-semibold text-orange-600' => $mins >= \App\Models\KitchenTicket::WARN_AFTER && $mins < \App\Models\KitchenTicket::LATE_AFTER, 'font-bold text-red-600' => $mins >= \App\Models\KitchenTicket::LATE_AFTER])>({{ $mins }} min)</span>
                                @else — @endif
                            </flux:table.cell>
                            <flux:table.cell class="tabular-nums">{{ $t->served_at?->format('H:i') ?? '—' }}</flux:table.cell>
                            <flux:table.cell>
                                <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-xs font-medium {{ $t->status->badgeClasses() }}"><span class="size-1.5 rounded-full {{ $t->status->dotClass() }}"></span>{{ $t->status->shortLabel() }}</span>
                                @if ($t->reject_reason)<div class="text-xs text-red-600">{{ $t->reject_reason }}</div>@endif
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row><flux:table.cell colspan="9" class="py-8 text-center text-zinc-500">Aucun bon ce jour-là.</flux:table.cell></flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
        </div>
    @endif

    <flux:modal name="reject" class="w-full max-w-sm">
        <form wire:submit="reject" class="space-y-4">
            <flux:heading size="lg">Refuser le bon</flux:heading>
            <flux:text>Le service est prévenu et les articles redeviennent « à envoyer ».</flux:text>
            <flux:input wire:model="rejectReason" label="Motif" placeholder="Rupture de poisson, plat indisponible…" required />
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Annuler</flux:button></flux:modal.close>
                <flux:button type="submit" variant="danger">Refuser</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
