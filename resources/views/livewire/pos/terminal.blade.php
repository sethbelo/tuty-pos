@php
    $order = $this->order;
    $availability = $this->availability;
    $user = auth()->user();
    $establishment = $user->establishment;
    $elapsed = fn ($date) => $date->diffInMinutes(now()) < 60
        ? (int) $date->diffInMinutes(now()).' min'
        : intdiv((int) $date->diffInMinutes(now()), 60).' h '.str_pad((string) ((int) $date->diffInMinutes(now()) % 60), 2, '0', STR_PAD_LEFT);
@endphp
{{-- Caisse plein écran : catalogue à gauche, panier / commandes en cours / tables à droite. --}}
<div
    class="flex flex-col lg:h-dvh"
    x-data="{
        fullscreen: !! document.fullscreenElement,
        now: new Date(),
        timer: null,
        init() {
            this.timer = setInterval(() => this.now = new Date(), 1000);
            document.addEventListener('fullscreenchange', () => this.fullscreen = !! document.fullscreenElement);
        },
        destroy() { clearInterval(this.timer) },
        toggleFullscreen() {
            document.fullscreenElement
                ? document.exitFullscreen?.()
                : document.documentElement.requestFullscreen?.().catch(() => {});
        },
        leave() { if (document.fullscreenElement) document.exitFullscreen?.() },
        get clock() { return this.now.toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' }) },
        get date() { return this.now.toLocaleDateString('fr-FR', { weekday: 'long', day: 'numeric', month: 'long' }) },
    }"
    x-on:keydown.window.f9.prevent="toggleFullscreen()"
>
    {{-- ===== Barre d'information ===== --}}
    <header class="flex h-14 shrink-0 items-center gap-3 border-b border-zinc-200 bg-white px-3 dark:border-zinc-700 dark:bg-zinc-950 sm:px-4">
        <x-app-logo-icon class="size-8 shrink-0" />
        <div class="min-w-0 leading-tight">
            <div class="truncate text-sm font-semibold text-zinc-900 dark:text-white">{{ $establishment->name }}</div>
            <div class="truncate text-xs capitalize text-zinc-500" x-text="date">{{ now()->translatedFormat('l j F') }}</div>
        </div>

        <flux:spacer />

        <div class="hidden items-center gap-2 md:flex">
            <button type="button" wire:click="showPanel('orders')" class="flex items-center gap-1.5 rounded-full bg-zinc-100 px-3 py-1 text-xs font-medium text-zinc-700 hover:bg-zinc-200 dark:bg-zinc-800 dark:text-zinc-200 dark:hover:bg-zinc-700">
                <flux:icon.papi-tasks class="size-3.5" />
                {{ $this->openOrders->count() }} en cours
            </button>
            <button type="button" wire:click="showPanel('tables')" class="flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 text-xs font-medium text-emerald-700 hover:bg-emerald-100 dark:bg-emerald-500/15 dark:text-emerald-300">
                <flux:icon.papi-chair class="size-3.5" />
                {{ $availability['freeTables'] }}/{{ $availability['tables'] }} tables libres · {{ $availability['freeSeats'] }} places
            </button>
            @if ($this->cashSession)
                <span class="flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 text-xs font-medium text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300">
                    <span class="size-1.5 rounded-full bg-emerald-500"></span>
                    Caisse ouverte depuis {{ $this->cashSession->opened_at->format('H:i') }}
                </span>
            @else
                <flux:button size="sm" variant="danger" icon="papi-lock" :href="route('pos.session')" wire:navigate x-on:click="leave()">Ouvrir la caisse</flux:button>
            @endif
        </div>

        <div class="hidden text-end leading-tight sm:block">
            <div class="font-mono text-lg font-semibold tabular-nums text-zinc-900 dark:text-white" x-text="clock">{{ now()->format('H:i') }}</div>
        </div>

        <flux:tooltip content="Plein écran (F9)" position="bottom">
            <flux:button variant="subtle" square size="sm" x-on:click="toggleFullscreen()" aria-label="Basculer le plein écran">
                <flux:icon.arrows-pointing-out class="size-5" x-show="! fullscreen" />
                <flux:icon.arrows-pointing-in class="size-5" x-show="fullscreen" x-cloak />
            </flux:button>
        </flux:tooltip>

        <livewire:layout.theme-switcher />

        <flux:dropdown position="bottom" align="end">
            <flux:profile :name="$user->name" :initials="$user->initials()" :avatar="$user->avatarUrl()" icon:trailing="chevron-down" class="shrink-0 max-lg:[&>span]:hidden" />
            <flux:menu class="w-60">
                <div class="px-2 py-1.5">
                    <div class="truncate text-sm font-semibold">{{ $user->name }}</div>
                    <div class="text-xs text-zinc-500">{{ $user->role->label() }}</div>
                </div>
                <flux:menu.separator />
                <flux:menu.item :href="route('pos.orders')" icon="papi-tasks" wire:navigate x-on:click="leave()">Commandes du jour</flux:menu.item>
                <flux:menu.item :href="route('pos.session')" icon="papi-piggy-bank" wire:navigate x-on:click="leave()">Session de caisse</flux:menu.item>
                @if ($user->hasRole(\App\Enums\Role::Manager))
                    <flux:menu.item :href="route('manager.dashboard')" icon="papi-pie" wire:navigate x-on:click="leave()">Tableau de bord</flux:menu.item>
                @endif
                <flux:menu.item :href="route('settings')" icon="papi-gears" wire:navigate x-on:click="leave()">Paramètres</flux:menu.item>
                <flux:menu.separator />
                <form method="POST" action="{{ route('logout') }}" class="w-full">
                    @csrf
                    <flux:menu.item as="button" type="submit" icon="papi-logout" class="w-full">Se déconnecter</flux:menu.item>
                </form>
            </flux:menu>
        </flux:dropdown>
    </header>

    <div class="grid min-h-0 flex-1 grid-cols-1 lg:grid-cols-[minmax(0,1fr)_26rem] xl:grid-cols-[minmax(0,1fr)_28rem]">
        {{-- ===== Catalogue ===== --}}
        <section class="flex min-h-0 min-w-0 flex-col" aria-label="Produits">
            {{-- Barre des catégories --}}
            <div class="flex shrink-0 items-center gap-3 border-b border-zinc-200 bg-white px-3 py-2 dark:border-zinc-700 dark:bg-zinc-900 sm:px-4">
                <nav class="flex min-w-0 flex-1 gap-2 overflow-x-auto py-1 [scrollbar-width:thin]" aria-label="Catégories">
                    <button type="button" wire:click="$set('categoryId', null)" aria-pressed="{{ $categoryId === null ? 'true' : 'false' }}"
                        @class([
                            'flex shrink-0 items-center gap-2 rounded-full px-4 py-2 text-sm font-semibold transition',
                            'bg-[var(--color-accent)] text-[var(--color-accent-foreground)] shadow-sm' => $categoryId === null,
                            'bg-zinc-100 text-zinc-700 hover:bg-zinc-200 dark:bg-zinc-800 dark:text-zinc-200 dark:hover:bg-zinc-700' => $categoryId !== null,
                        ])>
                        <flux:icon.papi-grid class="size-4" /> Tout
                    </button>
                    @foreach ($this->categories as $category)
                        <button type="button" wire:key="cat-{{ $category->id }}" wire:click="$set('categoryId', {{ $category->id }})" aria-pressed="{{ $categoryId === $category->id ? 'true' : 'false' }}"
                            @class([
                                'flex shrink-0 items-center gap-2 rounded-full px-4 py-2 text-sm font-semibold transition',
                                'bg-[var(--color-accent)] text-[var(--color-accent-foreground)] shadow-sm' => $categoryId === $category->id,
                                'bg-zinc-100 text-zinc-700 hover:bg-zinc-200 dark:bg-zinc-800 dark:text-zinc-200 dark:hover:bg-zinc-700' => $categoryId !== $category->id,
                            ])>
                            <span class="size-2.5 rounded-full bg-{{ $category->color }}-500"></span>
                            {{ $category->name }}
                        </button>
                    @endforeach
                </nav>
                <x-barcode-scanner />
                <div class="w-56 shrink-0 max-sm:w-40">
                    <flux:input wire:model.live.debounce.250ms="search" icon="papi-search" size="sm" placeholder="Produit ou code…" clearable aria-label="Rechercher un produit" />
                </div>
            </div>

            <div class="min-h-0 flex-1 overflow-y-auto p-3 sm:p-4">
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-4 2xl:grid-cols-5">
                    @forelse ($this->products as $product)
                        <button type="button" wire:key="p-{{ $product->id }}" wire:click="addProduct({{ $product->id }})"
                            @disabled($product->track_stock && (float) $product->stock_quantity <= 0)
                            class="group relative flex min-h-28 flex-col justify-between overflow-hidden rounded-xl border border-zinc-200 bg-white p-3 text-left shadow-xs transition hover:-translate-y-0.5 hover:border-brand-400 hover:shadow-md active:scale-[.98] disabled:cursor-not-allowed disabled:opacity-50 dark:border-zinc-700 dark:bg-zinc-800">
                            <span class="absolute inset-x-0 top-0 h-1 bg-{{ $product->category?->color ?? 'zinc' }}-500"></span>
                            <span class="text-sm font-semibold leading-tight text-zinc-800 dark:text-white">{{ $product->name }}</span>
                            <span class="mt-2 flex items-end justify-between gap-2">
                                <span class="text-base font-bold text-brand-600 dark:text-brand-400">{{ money($product->price) }}</span>
                                @if ($product->track_stock)
                                    <span @class(['text-xs', 'font-semibold text-red-600' => $product->isLowStock(), 'text-zinc-400' => ! $product->isLowStock()])>{{ qty($product->stock_quantity) }}</span>
                                @endif
                            </span>
                        </button>
                    @empty
                        <div class="col-span-full py-16 text-center text-zinc-500">Aucun produit trouvé.</div>
                    @endforelse
                </div>
            </div>
        </section>

        {{-- ===== Panneau de droite ===== --}}
        <aside class="flex min-h-[32rem] flex-col border-zinc-200 bg-white max-lg:border-t lg:min-h-0 lg:border-s dark:border-zinc-700 dark:bg-zinc-950" aria-label="Panier et salle">
            {{-- Onglets --}}
            <div class="shrink-0 border-b border-zinc-200 p-2 dark:border-zinc-700">
                @php
                    $kitchenActive = $this->kitchenTickets->filter(fn ($t) => in_array($t->status, \App\Enums\KitchenStatus::active(), true));
                    $kitchenReady = $kitchenActive->where('status', \App\Enums\KitchenStatus::Ready)->count();
                @endphp
                <div class="grid grid-cols-4 gap-1 rounded-lg bg-zinc-100 p-1 dark:bg-zinc-900" role="tablist" aria-label="Panneau" wire:poll.15s.visible>
                    @foreach (['cart' => ['Panier', 'papi-cutlery', $order ? qty($order->items->sum('quantity')) : null], 'orders' => ['En cours', 'papi-tasks', $this->openOrders->count()], 'kitchen' => ['Cuisine', 'papi-cutlery', $kitchenActive->count()], 'tables' => ['Tables', 'papi-chair', (string) $availability['freeTables']]] as $key => [$label, $icon, $badge])
                        <button type="button" role="tab" aria-selected="{{ $panel === $key ? 'true' : 'false' }}" wire:click="showPanel('{{ $key }}')"
                            @class([
                                'flex items-center justify-center gap-1.5 rounded-md px-2 py-2 text-sm font-medium transition',
                                'bg-white text-zinc-900 shadow-sm dark:bg-zinc-700 dark:text-white' => $panel === $key,
                                'text-zinc-500 hover:text-zinc-800 dark:hover:text-white' => $panel !== $key,
                            ])>
                            <flux:icon :icon="$icon" class="size-4 max-xl:hidden" />
                            <span>{{ $label }}</span>
                            @if ($badge !== null && $badge !== '0' && $badge !== 0)
                                <span @class([
                                    'rounded-full px-1.5 text-[11px] font-semibold',
                                    'bg-emerald-500 text-white' => $key === 'kitchen' && $kitchenReady > 0,
                                    'bg-zinc-200 text-zinc-700 dark:bg-zinc-600 dark:text-zinc-100' => ! ($key === 'kitchen' && $kitchenReady > 0),
                                ])>{{ $badge }}</span>
                            @endif
                        </button>
                    @endforeach
                </div>
            </div>

            @if ($panel === 'cart')
                {{-- ----- Panier ----- --}}
                @if ($order)
                    <div class="shrink-0 space-y-3 border-b border-zinc-200 p-4 dark:border-zinc-700">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <flux:heading size="lg">{{ $order->table ? $order->table->name : 'À emporter' }}</flux:heading>
                                    @if ($order->table)
                                        <span class="flex items-center gap-1 rounded-full px-2 py-0.5 text-xs font-medium text-white" style="background-color: var(--color-{{ $order->table->room->color }}-500)">{{ $order->table->room->name }}</span>
                                    @endif
                                </div>
                                <flux:text class="text-xs">{{ $order->reference() }} · ouverte à {{ $order->created_at->format('H:i') }} ({{ $elapsed($order->created_at) }}){{ $order->waiter ? ' · '.$order->waiter->name : '' }}</flux:text>
                            </div>
                            <div class="flex items-center gap-1">
                                <flux:badge size="sm" :color="$order->payment_status->color()">{{ $order->payment_status->label() }}</flux:badge>
                                <flux:dropdown align="end">
                                    <flux:button size="sm" variant="ghost" icon="ellipsis-vertical" aria-label="Actions sur la commande" />
                                    <flux:menu>
                                        <flux:menu.item icon="printer" :href="route('print.order', $order)" target="_blank">Bon de commande (cuisine)</flux:menu.item>
                                        <flux:menu.item icon="papi-newspaper" :href="route('print.quote', $order)" target="_blank">Devis (A4)</flux:menu.item>
                                        @can('pos.discount')
                                            <flux:modal.trigger name="discount"><flux:menu.item icon="papi-tag">Remise</flux:menu.item></flux:modal.trigger>
                                        @endcan
                                        @can('pos.on_account')
                                            <flux:menu.item icon="papi-clock" wire:click="closeOnAccount" wire:confirm="Clôturer cette commande avec un solde impayé ? Elle restera à régler dans le suivi des paiements.">Clôturer sans solder</flux:menu.item>
                                        @endcan
                                        <flux:menu.separator />
                                        @can('pos.cancel')
                                            <flux:modal.trigger name="cancel-order"><flux:menu.item icon="papi-trash" variant="danger">Annuler la commande</flux:menu.item></flux:modal.trigger>
                                        @endcan
                                        <flux:menu.item icon="papi-cross" wire:click="clearOrder">Fermer le ticket</flux:menu.item>
                                    </flux:menu>
                                </flux:dropdown>
                            </div>
                        </div>

                        @if ($order->table)
                            <div class="flex flex-wrap items-center gap-x-4 gap-y-2 text-sm">
                                <div class="flex items-center gap-2">
                                    <span class="text-zinc-500">Couverts</span>
                                    <flux:button size="xs" icon="papi-minus" wire:click="setGuests({{ max(1, (int) $order->guests - 1) }})" aria-label="Un couvert de moins" />
                                    <span class="w-6 text-center font-semibold">{{ $order->guests ?: '—' }}</span>
                                    <flux:button size="xs" icon="papi-plus" wire:click="setGuests({{ (int) $order->guests + 1 }})" aria-label="Un couvert de plus" />
                                    <span class="text-xs text-zinc-400">/ {{ $order->table->seats }} places</span>
                                </div>
                                @if ($this->zoneStaff->isNotEmpty())
                                    <div class="flex min-w-0 items-center gap-1.5">
                                        <span class="text-zinc-500">Service</span>
                                        <div class="flex -space-x-1.5">
                                            @foreach ($this->zoneStaff->take(3) as $a)
                                                <flux:avatar size="xs" circle :src="$a->user?->avatarUrl()" :name="$a->displayName()" class="ring-2 ring-white dark:ring-zinc-950" />
                                            @endforeach
                                        </div>
                                        <span class="truncate text-xs text-zinc-600 dark:text-zinc-300">{{ $this->zoneStaff->map->displayName()->join(', ') }}</span>
                                    </div>
                                @endif
                            </div>
                        @endif
                    </div>

                    <div class="min-h-0 flex-1 divide-y divide-zinc-100 overflow-y-auto dark:divide-zinc-800">
                        @forelse ($order->items as $item)
                            <div class="flex items-center gap-3 px-4 py-2.5" wire:key="item-{{ $item->id }}">
                                <div class="min-w-0 flex-1">
                                    <div class="truncate text-sm font-medium text-zinc-800 dark:text-white">{{ $item->name }}</div>
                                    <div class="flex flex-wrap items-center gap-x-2 text-xs text-zinc-500">
                                        <span>{{ money($item->unit_price) }} / u</span>
                                        @if ($item->notes)<span class="italic">« {{ $item->notes }} »</span>@endif
                                        @if ($item->product?->category?->sends_to_kitchen)
                                            @if ($item->unsentQuantity() > 0)
                                                <span class="font-medium text-amber-600 dark:text-amber-400">{{ qty($item->unsentQuantity()) }} à envoyer</span>
                                            @else
                                                <span class="text-sky-600 dark:text-sky-400">En cuisine</span>
                                            @endif
                                        @endif
                                    </div>
                                </div>
                                <div class="flex items-center gap-1">
                                    <flux:button size="xs" icon="papi-minus" wire:click="decrement({{ $item->id }})" aria-label="Retirer un {{ $item->name }}" />
                                    <span class="w-8 text-center text-sm font-semibold">{{ qty($item->quantity) }}</span>
                                    <flux:button size="xs" icon="papi-plus" wire:click="increment({{ $item->id }})" aria-label="Ajouter un {{ $item->name }}" />
                                </div>
                                <div class="w-24 text-right text-sm font-semibold">{{ money($item->total) }}</div>
                                <flux:button size="xs" variant="ghost" icon="papi-trash" wire:click="removeItem({{ $item->id }})" aria-label="Supprimer {{ $item->name }}" />
                            </div>
                        @empty
                            <div class="flex h-full flex-col items-center justify-center gap-2 p-8 text-center text-zinc-400">
                                <flux:icon.papi-cutlery class="size-10" />
                                <p class="text-sm">Touchez un produit pour l'ajouter.</p>
                            </div>
                        @endforelse
                    </div>

                    <div class="shrink-0 space-y-1 border-t border-zinc-200 p-4 text-sm dark:border-zinc-700">
                        <div class="flex justify-between"><span class="text-zinc-500">Sous-total</span><span>{{ money($order->subtotal) }}</span></div>
                        @if ((float) $order->discount > 0)
                            <div class="flex justify-between text-red-600"><span>Remise</span><span>− {{ money($order->discount) }}</span></div>
                        @endif
                        @if ((float) $order->amount_paid > 0)
                            <div class="flex justify-between text-green-700"><span>Déjà payé</span><span>{{ money($order->amount_paid) }}</span></div>
                        @endif
                        <div class="flex items-end justify-between pt-2">
                            <span class="font-semibold">{{ (float) $order->amount_paid > 0 ? 'Reste à payer' : 'Total' }}</span>
                            <span class="text-end">
                                <span class="block text-3xl font-bold text-zinc-900 dark:text-white">{{ money($order->balance()) }}</span>
                                @if ($equivalent = money_secondary($order->balance()))<span class="block text-sm text-zinc-500">{{ $equivalent }}</span>@endif
                            </span>
                        </div>
                        @if ($this->unsentKitchen > 0)
                            <flux:button class="mt-3 w-full" icon="papi-cutlery" wire:click="sendToKitchen">
                                Envoyer en cuisine ({{ qty($this->unsentKitchen) }})
                            </flux:button>
                        @endif
                        <div class="grid grid-cols-2 gap-2 pt-3">
                            <flux:button class="h-14 text-base" icon="papi-paper"
                                :href="route('print.receipt', ['order' => $order, 'format' => '80', 'auto' => 1])" target="_blank"
                                :disabled="$order->items->isEmpty()">
                                Addition
                            </flux:button>
                            <flux:button variant="primary" class="h-14 text-base" icon="banknotes" wire:click="openPayment" :disabled="$order->items->isEmpty()">
                                Paiement
                            </flux:button>
                        </div>
                    </div>
                @else
                    <div class="flex flex-1 flex-col items-center justify-center gap-4 p-8 text-center">
                        <x-app-logo-icon class="size-16 opacity-90" />
                        <flux:heading size="lg">Aucune commande sélectionnée</flux:heading>
                        <flux:text>Choisissez une table ou démarrez une vente à emporter. Toucher un produit crée aussi une vente à emporter.</flux:text>
                        <div class="flex flex-wrap justify-center gap-2">
                            <flux:button variant="primary" icon="papi-chair" wire:click="showPanel('tables')">Choisir une table</flux:button>
                            <flux:button icon="papi-add" wire:click="newTakeaway">Vente à emporter</flux:button>
                        </div>
                    </div>
                @endif

            @elseif ($panel === 'orders')
                {{-- ----- Commandes en cours ----- --}}
                <div class="flex shrink-0 items-center justify-between gap-2 px-4 pt-3">
                    <flux:text size="sm">{{ $this->openOrders->count() }} commande(s) ouverte(s) · {{ money($this->openOrders->sum(fn ($o) => $o->balance())) }} à encaisser</flux:text>
                    <flux:button size="sm" icon="papi-add" wire:click="newTakeaway">À emporter</flux:button>
                </div>
                <div class="min-h-0 flex-1 space-y-2 overflow-y-auto p-3">
                    @forelse ($this->openOrders as $open)
                        <button type="button" wire:key="open-{{ $open->id }}" wire:click="loadOrder({{ $open->id }})"
                            @class([
                                'flex w-full items-center gap-3 rounded-xl border p-3 text-left transition hover:border-zinc-400 dark:hover:border-zinc-500',
                                'border-[var(--color-accent)] ring-1 ring-[var(--color-accent)]' => $open->id === $orderId,
                                'border-zinc-200 dark:border-zinc-700' => $open->id !== $orderId,
                            ])>
                            <span class="grid size-11 shrink-0 place-items-center rounded-lg text-sm font-bold text-white"
                                style="background-color: var(--color-{{ $open->table?->room?->color ?? 'zinc' }}-500)">
                                {{ $open->table ? \Illuminate\Support\Str::limit($open->table->name, 4, '') : 'EMP' }}
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-sm font-semibold text-zinc-900 dark:text-white">
                                    {{ $open->table ? $open->table->room->name.' · '.$open->table->name : 'À emporter' }}
                                </span>
                                <span class="block truncate text-xs text-zinc-500">
                                    {{ $open->reference() }} · {{ $open->items_count }} article(s) · {{ $elapsed($open->created_at) }} · {{ $open->waiter?->name ?? $open->user?->name }}
                                </span>
                                @if ($last = $open->kitchenTickets->first())
                                    <span class="mt-1 inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[11px] font-medium {{ $last->status->badgeClasses() }}">
                                        <span class="size-1.5 rounded-full {{ $last->status->dotClass() }}"></span>Cuisine : {{ $last->status->shortLabel() }}
                                    </span>
                                @endif
                            </span>
                            <span class="text-end">
                                <span class="block text-sm font-bold">{{ money($open->total) }}</span>
                                @if ($open->payment_status !== \App\Enums\PaymentStatus::Unpaid)
                                    <flux:badge size="sm" :color="$open->payment_status->color()">{{ $open->payment_status->label() }}</flux:badge>
                                @endif
                            </span>
                        </button>
                    @empty
                        <div class="flex h-full flex-col items-center justify-center gap-2 p-8 text-center text-zinc-400">
                            <flux:icon.papi-tasks class="size-10" />
                            <p class="text-sm">Aucune commande en cours.</p>
                        </div>
                    @endforelse
                </div>

            @elseif ($panel === 'kitchen')
                {{-- ----- Commandes envoyées en cuisine ----- --}}
                <div class="shrink-0 space-y-2 px-4 pt-3">
                    <flux:text size="sm">Bons envoyés en cuisine aujourd'hui. La liste se met à jour toute seule.</flux:text>
                    <x-kitchen-legend />
                </div>
                <div class="min-h-0 flex-1 space-y-2 overflow-y-auto p-3">
                    @forelse ($this->kitchenTickets as $ticket)
                        <x-kitchen-ticket-card :ticket="$ticket" compact wire:key="kt-{{ $ticket->id }}">
                            @if ($ticket->status === \App\Enums\KitchenStatus::Ready)
                                <flux:button size="sm" variant="primary" icon="papi-check" wire:click="markServed({{ $ticket->id }})">Servie</flux:button>
                            @endif
                            <flux:button size="sm" variant="ghost" wire:click="loadOrder({{ $ticket->order_id }})">Ouvrir</flux:button>
                        </x-kitchen-ticket-card>
                    @empty
                        <div class="flex h-full flex-col items-center justify-center gap-2 p-8 text-center text-zinc-400">
                            <flux:icon.papi-cutlery class="size-10" />
                            <p class="text-sm">Aucun bon envoyé en cuisine aujourd'hui.</p>
                        </div>
                    @endforelse
                </div>

            @else
                {{-- ----- Tables et places ----- --}}
                <div class="shrink-0 space-y-3 px-4 pt-3">
                    <div class="flex items-center justify-between gap-2">
                        <flux:text size="sm">
                            <strong class="text-zinc-900 dark:text-white">{{ $availability['freeTables'] }}</strong> table(s) libre(s) sur {{ $availability['tables'] }}
                            · <strong class="text-zinc-900 dark:text-white">{{ $availability['freeSeats'] }}</strong> place(s) libre(s)
                        </flux:text>
                        <flux:button size="sm" icon="papi-add" wire:click="newTakeaway">À emporter</flux:button>
                    </div>
                    @if ($this->rooms->count() > 1)
                        <div class="flex gap-1.5 overflow-x-auto pb-1">
                            <button type="button" wire:click="setZone(null)" @class(['shrink-0 rounded-full px-3 py-1 text-xs font-medium', 'bg-zinc-900 text-white dark:bg-white dark:text-zinc-900' => $zoneId === null, 'bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300' => $zoneId !== null])>Toutes les zones</button>
                            @foreach ($this->rooms as $room)
                                <button type="button" wire:key="zf-{{ $room->id }}" wire:click="setZone({{ $room->id }})"
                                    @class(['flex shrink-0 items-center gap-1.5 rounded-full px-3 py-1 text-xs font-medium', 'bg-zinc-900 text-white dark:bg-white dark:text-zinc-900' => $zoneId === $room->id, 'bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300' => $zoneId !== $room->id])>
                                    <span class="size-2 rounded-full" style="background-color: var(--color-{{ $room->color }}-500)"></span>{{ $room->name }}
                                </button>
                            @endforeach
                        </div>
                    @endif
                    <div class="flex items-center gap-4 text-xs text-zinc-500">
                        <span class="flex items-center gap-1.5"><span class="size-3 rounded border-2 border-emerald-500 bg-emerald-50 dark:bg-emerald-500/15"></span> Libre</span>
                        <span class="flex items-center gap-1.5"><span class="size-3 rounded border-2 border-[var(--color-accent)] bg-[color-mix(in_oklab,var(--color-accent)_15%,transparent)]"></span> Occupée</span>
                    </div>
                </div>
                <div class="min-h-0 flex-1 space-y-5 overflow-y-auto p-4">
                    @forelse ($this->rooms->when($zoneId, fn ($rooms) => $rooms->where('id', $zoneId)) as $room)
                        @php $free = $room->tables->filter(fn ($t) => ! $t->openOrder); @endphp
                        <div wire:key="room-{{ $room->id }}">
                            <div class="mb-2 flex items-center justify-between gap-2">
                                <div class="flex min-w-0 items-center gap-2">
                                    <span class="size-2.5 rounded-full" style="background-color: var(--color-{{ $room->color }}-500)"></span>
                                    <span class="truncate font-semibold text-zinc-900 dark:text-white">{{ $room->name }}</span>
                                    <span class="text-xs text-zinc-500">{{ $free->count() }}/{{ $room->tables->count() }} libres · {{ $free->sum('seats') }} pl.</span>
                                </div>
                            </div>
                            @if ($room->assignments->isNotEmpty())
                                <div class="mb-2 flex flex-wrap gap-1.5">
                                    @foreach ($room->assignments as $a)
                                        <span class="flex items-center gap-1 rounded-full bg-zinc-100 py-0.5 pe-2 ps-0.5 text-xs dark:bg-zinc-800" title="{{ $a->kind->label() }}{{ $a->shift ? ' · '.$a->shift : '' }}">
                                            <flux:avatar size="xs" circle :src="$a->user?->avatarUrl()" :name="$a->displayName()" class="!size-5" />
                                            {{ $a->displayName() }}
                                            @if ($a->kind === \App\Enums\AssignmentKind::Contractor)<span class="text-violet-600 dark:text-violet-300">· prestataire</span>@endif
                                        </span>
                                    @endforeach
                                </div>
                            @endif
                            <div class="grid grid-cols-4 gap-2">
                                @foreach ($room->tables as $table)
                                    @php $open = $table->openOrder; @endphp
                                    <button type="button" wire:key="t-{{ $table->id }}" wire:click="selectTable({{ $table->id }})"
                                        aria-label="{{ $room->name }}, table {{ $table->name }}, {{ $table->seats }} places, {{ $open ? 'occupée' : 'libre' }}"
                                        @class([
                                            'flex flex-col items-center justify-center border-2 p-1 text-center transition hover:scale-[1.03]',
                                            $table->shape->classes(),
                                            'border-[var(--color-accent)] bg-[color-mix(in_oklab,var(--color-accent)_15%,transparent)] text-zinc-900 dark:text-white' => $open,
                                            'border-emerald-500 bg-emerald-50 text-emerald-900 dark:bg-emerald-500/10 dark:text-emerald-100' => ! $open,
                                            'ring-2 ring-offset-2 ring-[var(--color-accent)] dark:ring-offset-zinc-950' => $open && $open->id === $orderId,
                                        ])>
                                        <span class="text-base font-bold leading-tight">{{ $table->name }}</span>
                                        @if ($open)
                                            <span class="text-[11px] font-semibold">{{ money($open->total) }}</span>
                                            <span class="text-[10px] opacity-70">{{ $elapsed($open->created_at) }}</span>
                                        @else
                                            <span class="flex items-center gap-0.5 text-[11px]"><flux:icon.papi-users class="size-3" />{{ $table->seats }}</span>
                                        @endif
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @empty
                        <flux:callout icon="papi-info">Aucune zone n'est configurée. Un administrateur peut en créer dans « Zones & tables ».</flux:callout>
                    @endforelse
                </div>
            @endif
        </aside>
    </div>

    {{-- Encaissement --}}
    <flux:modal name="payment" class="w-full max-w-lg">
        @if ($order = $this->order)
            <form wire:submit="pay" class="space-y-5">
                <div>
                    <flux:heading size="lg">Encaissement · {{ $order->reference() }}</flux:heading>
                    <flux:text>Reste à payer : <strong class="text-zinc-900 dark:text-white">{{ money($order->balance()) }}</strong>@if ($equivalent = money_secondary($order->balance())) <span class="text-zinc-500">({{ $equivalent }})</span>@endif</flux:text>
                </div>

                @php
                    $est = auth()->user()->establishment;
                    $inSecondary = $payCurrency === 'secondary' && $this->canPayInSecondary();
                    $balanceIn = $inSecondary ? $est->toSecondary($order->balance()) : $order->balance();
                    $tenderedLocal = is_numeric($payAmount) ? ($inSecondary ? $est->fromSecondary($payAmount) : (float) $payAmount) : null;
                @endphp
                @if ($this->canPayInSecondary())
                    <flux:radio.group wire:model.live="payCurrency" variant="segmented" aria-label="Devise du paiement">
                        <flux:radio value="main" :label="$est->currency_code.' ('.$est->currency.')'" />
                        <flux:radio value="secondary" :label="$est->secondary_currency.' ('.$est->secondarySymbol().')'" />
                    </flux:radio.group>
                    @if ($inSecondary)
                        <flux:text size="sm">Taux du jour : 1 {{ $est->secondarySymbol() }} = {{ number_format((float) $est->exchange_rate, 0, ',', "\u{202F}") }} {{ $est->currency }} · à payer ≈ {{ \App\Support\Money::formatIn($balanceIn, $est->secondary_currency) }}</flux:text>
                    @endif
                @endif

                <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                    @foreach ($methods as $method)
                        <button type="button" wire:click="$set('payMethod', '{{ $method->value }}')" wire:key="m-{{ $method->value }}"
                            @class([
                                'flex flex-col items-center gap-1 rounded-xl border-2 p-3 text-sm font-medium transition',
                                'border-[var(--color-accent)] bg-[color-mix(in_oklab,var(--color-accent)_12%,transparent)] text-zinc-900 dark:text-white' => $payMethod === $method->value,
                                'border-zinc-200 dark:border-zinc-600' => $payMethod !== $method->value,
                            ])>
                            <flux:icon :name="$method->icon()" class="size-6" />
                            {{ $method->label() }}
                        </button>
                    @endforeach
                </div>

                <flux:input wire:model.live.debounce.300ms="payAmount" type="number" step="any" min="0"
                    :label="($payMethod === 'cash' ? 'Montant remis par le client' : 'Montant à encaisser').($inSecondary ? ' ('.$est->secondary_currency.')' : '')" class:input="text-2xl font-bold" />
                @if ($inSecondary && $tenderedLocal)
                    <flux:text size="sm">Soit {{ money($tenderedLocal) }} au taux du jour.</flux:text>
                @endif

                @if ($payMethod === 'cash' && ! $inSecondary)
                    @php
                        $balance = $order->balance();
                        $suggestions = collect([$balance, ceil($balance / 500) * 500, ceil($balance / 1000) * 1000, ceil($balance / 5000) * 5000, ceil($balance / 10000) * 10000])->unique()->filter(fn ($v) => $v > 0)->take(5);
                    @endphp
                    <div class="flex flex-wrap gap-2">
                        @foreach ($suggestions as $s)
                            <flux:button size="sm" wire:click="setTendered({{ $s }})">{{ money($s) }}</flux:button>
                        @endforeach
                    </div>
                    @if (is_numeric($payAmount) && (float) $payAmount > $balance)
                        <flux:callout color="green" icon="banknotes">Monnaie à rendre : <strong>{{ money((float) $payAmount - $balance) }}</strong></flux:callout>
                    @endif
                @elseif ($payMethod === 'cash')
                    @if ($tenderedLocal && $tenderedLocal > $order->balance())
                        <flux:callout color="green" icon="banknotes">Monnaie à rendre : <strong>{{ money($tenderedLocal - $order->balance()) }}</strong></flux:callout>
                    @endif
                @else
                    <flux:input wire:model="payReference" label="Référence (n° de transaction, chèque…)" placeholder="Facultatif" />
                @endif

                @if ($tenderedLocal && $tenderedLocal < $order->balance() && $tenderedLocal > 0)
                    <flux:callout color="amber" icon="papi-info">Paiement partiel : il restera {{ money($order->balance() - $tenderedLocal) }} à régler.</flux:callout>
                @endif
                <flux:error name="amount" />

                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Annuler</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary" icon="papi-check">Valider le paiement</flux:button>
                </div>
            </form>
        @endif
    </flux:modal>

    {{-- Paiement terminé --}}
    <flux:modal name="paid" class="w-full max-w-md">
        <div class="space-y-5 text-center">
            <div class="mx-auto flex size-14 items-center justify-center rounded-full bg-green-100 text-green-700"><flux:icon.papi-check class="size-8" /></div>
            <flux:heading size="lg">Commande payée</flux:heading>
            @if ($lastChange)
                <flux:text class="text-lg">Monnaie à rendre : <strong class="text-zinc-900 dark:text-white">{{ $lastChange }}</strong></flux:text>
            @endif
            @if ($paidOrderId)
                <div class="space-y-2">
                    <flux:text>Imprimer le reçu :</flux:text>
                    <div class="flex justify-center gap-2">
                        <flux:button icon="printer" :href="route('print.receipt', ['order' => $paidOrderId, 'format' => '58', 'auto' => 1])" target="_blank">58 mm</flux:button>
                        <flux:button icon="printer" variant="primary" :href="route('print.receipt', ['order' => $paidOrderId, 'format' => '80', 'auto' => 1])" target="_blank">80 mm</flux:button>
                        <flux:button icon="printer" :href="route('print.receipt', ['order' => $paidOrderId, 'format' => 'a4', 'auto' => 1])" target="_blank">A4</flux:button>
                    </div>
                </div>
            @endif
            <flux:modal.close><flux:button variant="ghost" class="w-full">Nouvelle vente</flux:button></flux:modal.close>
        </div>
    </flux:modal>

    {{-- Remise --}}
    <flux:modal name="discount" class="w-full max-w-sm">
        <form wire:submit="applyDiscount" class="space-y-4">
            <flux:heading size="lg">Remise sur la commande</flux:heading>
            <flux:input wire:model="discount" type="number" step="any" min="0" label="Montant de la remise" />
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Annuler</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary">Appliquer</flux:button>
            </div>
        </form>
    </flux:modal>

    {{-- Annulation --}}
    <flux:modal name="cancel-order" class="w-full max-w-sm">
        <div class="space-y-4">
            <flux:heading size="lg">Annuler la commande ?</flux:heading>
            <flux:text>La table sera libérée. Une commande ayant déjà reçu un paiement ne peut pas être annulée.</flux:text>
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Retour</flux:button></flux:modal.close>
                <flux:button variant="danger" wire:click="cancelOrder">Annuler la commande</flux:button>
            </div>
        </div>
    </flux:modal>
</div>
