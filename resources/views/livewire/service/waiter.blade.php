@php
    use App\Enums\KitchenStatus;
    $table = $this->table;
    $order = $this->order;
    $ready = $this->myTickets->where('status', KitchenStatus::Ready);
    $cartCount = $this->cartCount();
@endphp
<div
    class="flex min-h-dvh flex-col lg:h-dvh"
    wire:poll.8s.visible
    x-data="{
        check(ids) {
            const news = window.TutyService.fresh('tuty.ready.{{ auth()->id() }}', ids);
            if (news.length) {
                window.TutyService.beep(3);
                window.TutyService.notify('Commande prête', news.length > 1 ? news.length + ' bons sont prêts à servir.' : 'Un bon est prêt à servir.', 'tuty-ready');
            }
        },
    }"
    x-init="check(@js($readyIds)); $wire.$watch('readyIds', ids => check(ids))"
>
    <x-service-header title="Service en salle" push="waiter">
        @if ($ready->isNotEmpty())
            <button type="button" wire:click="show('suivi')" class="flex animate-pulse items-center gap-1.5 rounded-full bg-emerald-500 px-3 py-1 text-xs font-semibold text-white">
                <flux:icon.bell class="size-4" /> {{ $ready->count() }} prête(s)
            </button>
        @endif
    </x-service-header>

    {{-- Navigation : Tables / Commande / Suivi --}}
    <nav class="order-last sticky bottom-0 z-30 grid grid-cols-3 border-t border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-950 lg:order-none lg:static lg:border-b lg:border-t-0" aria-label="Écrans">
        @foreach (['tables' => ['Tables', 'papi-chair', null], 'menu' => [$table ? 'Table '.$table->name : 'Commande', 'papi-cutlery', $cartCount ?: null], 'suivi' => ['Suivi', 'papi-tasks', $ready->count() ?: null]] as $key => [$label, $icon, $badge])
            <button type="button" wire:click="show('{{ $key }}')" aria-current="{{ $view === $key ? 'page' : 'false' }}"
                @class([
                    'relative flex flex-col items-center justify-center gap-0.5 py-2 text-xs font-medium transition lg:flex-row lg:gap-2 lg:py-3 lg:text-sm',
                    'text-[var(--color-accent-content)]' => $view === $key,
                    'text-zinc-500 hover:text-zinc-800 dark:hover:text-white' => $view !== $key,
                ])>
                <flux:icon :icon="$icon" class="size-5" />
                {{ $label }}
                @if ($badge)
                    <span @class(['absolute end-[28%] top-1 rounded-full px-1.5 text-[10px] font-bold text-white lg:static', 'bg-emerald-500' => $key === 'suivi', 'bg-[var(--color-accent)]' => $key !== 'suivi'])>{{ qty($badge) }}</span>
                @endif
                @if ($view === $key)<span class="absolute inset-x-6 bottom-0 h-0.5 rounded-full bg-[var(--color-accent)] max-lg:top-0 max-lg:bottom-auto"></span>@endif
            </button>
        @endforeach
    </nav>

    <main class="min-h-0 flex-1 overflow-x-hidden overflow-y-auto bg-zinc-50 dark:bg-zinc-900">
        @if ($view === 'tables')
            {{-- ===== Choix de la table ===== --}}
            <div class="mx-auto max-w-5xl space-y-6 p-4">
                <div>
                    <flux:heading size="lg">Choisissez une table</flux:heading>
                    <flux:text>Vos zones apparaissent en premier. Une table occupée reprend la commande en cours.</flux:text>
                </div>
                @forelse ($this->rooms as $room)
                    @php $isMine = in_array($room->id, $this->myRoomIds, true); @endphp
                    <section wire:key="room-{{ $room->id }}" class="space-y-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="size-3 rounded-full" style="background-color: var(--color-{{ $room->color }}-500)"></span>
                            <h2 class="font-semibold text-zinc-900 dark:text-white">{{ $room->name }}</h2>
                            @if ($isMine)<flux:badge size="sm" color="violet">Ma zone</flux:badge>@endif
                            @if ($room->assignments->isNotEmpty())
                                <span class="text-xs text-zinc-500">{{ $room->assignments->map->displayName()->join(', ') }}</span>
                            @endif
                        </div>
                        <div class="grid grid-cols-3 gap-3 sm:grid-cols-5 lg:grid-cols-7">
                            @foreach ($room->tables as $t)
                                @php $open = $t->openOrder; @endphp
                                <button type="button" wire:key="t-{{ $t->id }}" wire:click="selectTable({{ $t->id }})"
                                    aria-label="Table {{ $t->name }}, {{ $t->seats }} places, {{ $open ? 'occupée' : 'libre' }}"
                                    @class([
                                        'flex flex-col items-center justify-center border-2 p-1 text-center transition active:scale-95',
                                        $t->shape->classes(),
                                        'border-[var(--color-accent)] bg-[color-mix(in_oklab,var(--color-accent)_15%,transparent)]' => $open,
                                        'border-emerald-500 bg-emerald-50 dark:bg-emerald-500/10' => ! $open,
                                        'ring-2 ring-offset-2 ring-zinc-900 dark:ring-white dark:ring-offset-zinc-900' => $tableId === $t->id,
                                    ])>
                                    <span class="text-lg font-bold leading-tight text-zinc-900 dark:text-white">{{ $t->name }}</span>
                                    <span class="flex items-center gap-0.5 text-[11px] text-zinc-500"><flux:icon.papi-users class="size-3" />{{ $t->seats }}</span>
                                    @if ($open)<span class="max-w-full truncate px-1 text-[10px] font-medium text-zinc-700 dark:text-zinc-200">{{ $open->waiter?->name ?? 'Occupée' }}</span>@endif
                                </button>
                            @endforeach
                        </div>
                    </section>
                @empty
                    <flux:callout icon="papi-info">Aucune zone n'est configurée. Un administrateur peut en créer dans « Zones & tables ».</flux:callout>
                @endforelse
            </div>

        @elseif ($view === 'menu' && $table)
            {{-- ===== Composition de la commande ===== --}}
            <div class="grid min-h-full lg:h-full lg:grid-cols-[minmax(0,1fr)_24rem]">
                <section class="flex min-h-0 min-w-0 flex-col" aria-label="Carte">
                    <div class="sticky top-0 z-10 space-y-2 border-b border-zinc-200 bg-white p-3 dark:border-zinc-700 dark:bg-zinc-900">
                        <div class="flex items-center gap-2">
                            <flux:button size="sm" variant="ghost" icon="arrow-left" wire:click="show('tables')" aria-label="Changer de table" />
                            <div class="min-w-0 flex-1 leading-tight">
                                <div class="font-semibold text-zinc-900 dark:text-white">Table {{ $table->name }} · {{ $table->room->name }}</div>
                                <div class="text-xs text-zinc-500">{{ $table->seats }} places{{ $order ? ' · '.$order->reference().' en cours · '.money($order->total) : ' · nouvelle commande' }}</div>
                            </div>
                        </div>
                        <flux:input wire:model.live.debounce.250ms="search" icon="papi-search" size="sm" placeholder="Rechercher un plat, une boisson…" clearable aria-label="Rechercher un article" />
                        <nav class="flex gap-2 overflow-x-auto pb-1" aria-label="Catégories">
                            <button type="button" wire:click="$set('categoryId', null)" @class(['shrink-0 rounded-full px-3 py-1.5 text-sm font-medium', 'bg-[var(--color-accent)] text-[var(--color-accent-foreground)]' => $categoryId === null, 'bg-zinc-100 text-zinc-700 dark:bg-zinc-800 dark:text-zinc-200' => $categoryId !== null])>Tout</button>
                            @foreach ($this->categories as $category)
                                <button type="button" wire:key="c-{{ $category->id }}" wire:click="$set('categoryId', {{ $category->id }})"
                                    @class(['flex shrink-0 items-center gap-1.5 rounded-full px-3 py-1.5 text-sm font-medium', 'bg-[var(--color-accent)] text-[var(--color-accent-foreground)]' => $categoryId === $category->id, 'bg-zinc-100 text-zinc-700 dark:bg-zinc-800 dark:text-zinc-200' => $categoryId !== $category->id])>
                                    <span class="size-2 rounded-full bg-{{ $category->color }}-500"></span>{{ $category->name }}
                                    @if ($category->sends_to_kitchen)<flux:icon.papi-cutlery class="size-3.5 opacity-70" />@endif
                                </button>
                            @endforeach
                        </nav>
                    </div>
                    <div class="grid grid-cols-2 gap-2 p-3 sm:grid-cols-3 xl:grid-cols-4">
                        @forelse ($this->products as $product)
                            @php $inCart = $cart['p'.$product->id]['qty'] ?? 0; @endphp
                            <button type="button" wire:key="p-{{ $product->id }}" wire:click="add({{ $product->id }})"
                                class="relative flex min-h-20 flex-col justify-between overflow-hidden rounded-xl border border-zinc-200 bg-white p-2.5 text-left shadow-xs transition active:scale-[.97] dark:border-zinc-700 dark:bg-zinc-800">
                                <span class="absolute inset-x-0 top-0 h-1 bg-{{ $product->category?->color ?? 'zinc' }}-500"></span>
                                <span class="text-sm font-semibold leading-tight text-zinc-800 dark:text-white">{{ $product->name }}</span>
                                <span class="mt-1 flex items-center justify-between gap-1 text-sm">
                                    <span class="font-bold text-brand-600 dark:text-brand-400">{{ money($product->price) }}</span>
                                    @if ($inCart)<span class="rounded-full bg-[var(--color-accent)] px-2 text-xs font-bold text-[var(--color-accent-foreground)]">{{ $inCart }}</span>@endif
                                </span>
                            </button>
                        @empty
                            <div class="col-span-full py-12 text-center text-zinc-500">Aucun article trouvé.</div>
                        @endforelse
                    </div>
                </section>

                {{-- Sur mobile, raccourci vers le panier, placé sous la carte. --}}
                @if ($cart)
                    <a href="#panier" class="sticky bottom-3 z-20 mx-3 mb-3 flex items-center justify-between rounded-2xl bg-zinc-900 px-4 py-3 text-sm font-semibold text-white shadow-lg lg:hidden dark:bg-white dark:text-zinc-900">
                        <span>Voir le panier · {{ qty($cartCount) }} article(s)</span>
                        <span>{{ money($this->cartTotal()) }}</span>
                    </a>
                @endif

                {{-- Panier à envoyer --}}
                <aside id="panier" class="flex min-w-0 scroll-mt-16 flex-col border-zinc-200 bg-white max-lg:border-t lg:min-h-0 lg:border-s dark:border-zinc-700 dark:bg-zinc-950" aria-label="Commande à envoyer">
                    <div class="flex items-center justify-between border-b border-zinc-200 px-4 py-3 dark:border-zinc-700">
                        <flux:heading>À envoyer · table {{ $table->name }}</flux:heading>
                        @if ($cart)<flux:button size="xs" variant="ghost" wire:click="clearCart" wire:confirm="Vider le panier ?">Vider</flux:button>@endif
                    </div>
                    <div class="min-h-0 flex-1 divide-y divide-zinc-100 overflow-y-auto dark:divide-zinc-800">
                        @forelse ($cart as $key => $line)
                            <div class="space-y-1.5 px-4 py-2.5" wire:key="line-{{ $key }}">
                                <div class="flex items-center gap-2">
                                    <div class="min-w-0 flex-1">
                                        <div class="truncate text-sm font-medium text-zinc-900 dark:text-white">{{ $line['name'] }}</div>
                                        <div class="flex items-center gap-1.5 text-xs text-zinc-500">
                                            {{ money($line['price']) }}
                                            @if ($line['kitchen'])<span class="flex items-center gap-0.5 text-sky-600 dark:text-sky-400"><flux:icon.papi-cutlery class="size-3" /> cuisine</span>@endif
                                        </div>
                                    </div>
                                    <flux:button size="xs" icon="papi-minus" wire:click="decrement('{{ $key }}')" aria-label="Un {{ $line['name'] }} de moins" />
                                    <span class="w-6 text-center text-sm font-bold">{{ $line['qty'] }}</span>
                                    <flux:button size="xs" icon="papi-plus" wire:click="increment('{{ $key }}')" aria-label="Un {{ $line['name'] }} de plus" />
                                </div>
                                <div class="flex items-center gap-1">
                                    <input type="text" wire:model.blur="cart.{{ $key }}.note" maxlength="120" placeholder="Remarque (sans piment, bien cuit…)" aria-label="Remarque pour {{ $line['name'] }}"
                                        class="h-8 min-w-0 flex-1 rounded-md border border-zinc-200 bg-zinc-50 px-2 text-xs dark:border-zinc-700 dark:bg-zinc-900" />
                                    @if ($line['qty'] > 1)
                                        <flux:tooltip content="Séparer une portion (remarque différente)">
                                            <flux:button size="xs" variant="ghost" icon="chat-bubble-left-ellipsis" wire:click="split('{{ $key }}')" aria-label="Séparer une portion de {{ $line['name'] }}" />
                                        </flux:tooltip>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <div class="p-8 text-center text-sm text-zinc-400">Touchez les articles pour composer la commande.</div>
                        @endforelse

                        @if ($order && $order->items->isNotEmpty())
                            <details class="px-4 py-3 text-sm">
                                <summary class="cursor-pointer font-medium text-zinc-700 dark:text-zinc-200">Déjà commandé ({{ qty($order->items->sum('quantity')) }})</summary>
                                <ul class="mt-2 space-y-1 text-zinc-600 dark:text-zinc-300">
                                    @foreach ($order->items as $item)
                                        <li class="flex justify-between gap-2">
                                            <span>{{ qty($item->quantity) }}× {{ $item->name }}@if ($item->notes) <em class="text-xs">({{ $item->notes }})</em>@endif</span>
                                            <span class="text-xs text-zinc-400">{{ $item->product?->category?->sends_to_kitchen ? ($item->unsentQuantity() > 0 ? 'à envoyer' : 'en cuisine') : '' }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                                @if ($last = $order->kitchenTickets->first())
                                    <p class="mt-2 inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-xs font-medium {{ $last->status->badgeClasses() }}">
                                        <span class="size-1.5 rounded-full {{ $last->status->dotClass() }}"></span>Dernier bon : {{ $last->status->label() }}
                                    </p>
                                @endif
                            </details>
                        @endif
                    </div>
                    <div class="space-y-3 border-t border-zinc-200 p-4 dark:border-zinc-700">
                        @if (collect($cart)->contains('kitchen', true))
                            <input type="text" wire:model.blur="kitchenNote" maxlength="255" placeholder="Note pour la cuisine (allergie, à servir ensemble…)" aria-label="Note pour la cuisine"
                                class="h-9 w-full rounded-lg border border-zinc-200 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-900" />
                        @endif
                        <div class="flex items-end justify-between">
                            <span class="text-sm text-zinc-500">{{ qty($cartCount) }} article(s)</span>
                            <span class="text-2xl font-bold text-zinc-900 dark:text-white">{{ money($this->cartTotal()) }}</span>
                        </div>
                        <flux:button variant="primary" class="h-14 w-full text-base" icon="paper-airplane" wire:click="send" :disabled="! $cart">
                            Envoyer · table {{ $table->name }}
                        </flux:button>
                        <flux:error name="cart" />
                    </div>
                </aside>
            </div>

        @else
            {{-- ===== Suivi des bons ===== --}}
            <div class="mx-auto max-w-3xl space-y-4 p-4">
                <div class="space-y-2">
                    <flux:heading size="lg">Mes commandes en cuisine</flux:heading>
                    <flux:text>Vous êtes prévenu·e dès qu'un plat est prêt. Marquez-le « Servi » une fois en salle.</flux:text>
                    <x-kitchen-legend />
                </div>
                @forelse ($this->myTickets as $ticket)
                    <x-kitchen-ticket-card :ticket="$ticket" wire:key="mt-{{ $ticket->id }}">
                        @if ($ticket->status === KitchenStatus::Ready)
                            <flux:button variant="primary" icon="papi-check" wire:click="markServed({{ $ticket->id }})">Servi</flux:button>
                        @endif
                        @if ($ticket->order?->table && $ticket->order->status === \App\Enums\OrderStatus::Open)
                            <flux:button size="sm" variant="ghost" wire:click="selectTable({{ $ticket->order->dining_table_id }})">Table {{ $ticket->order->table->name }}</flux:button>
                        @endif
                    </x-kitchen-ticket-card>
                @empty
                    <div class="rounded-xl border-2 border-dashed border-zinc-200 p-10 text-center text-zinc-500 dark:border-zinc-700">Aucun bon envoyé aujourd'hui.</div>
                @endforelse
            </div>
        @endif
    </main>
</div>
