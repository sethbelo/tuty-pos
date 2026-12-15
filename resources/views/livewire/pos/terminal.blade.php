<div class="-m-6 flex h-[calc(100dvh-3.5rem)] flex-col lg:-m-8 lg:h-dvh">
    {{-- Barre supérieure --}}
    <div class="flex flex-wrap items-center gap-2 border-b border-zinc-200 bg-white px-4 py-3 dark:border-zinc-700 dark:bg-zinc-900">
        <flux:modal.trigger name="tables">
            <flux:button icon="papi-chair" variant="primary">
                @if ($this->order?->table)
                    {{ $this->order->table->room->name }} · {{ $this->order->table->name }}
                @elseif ($this->order)
                    À emporter · {{ $this->order->reference() }}
                @else
                    Choisir une table
                @endif
            </flux:button>
        </flux:modal.trigger>
        <flux:button icon="papi-add" wire:click="newTakeaway">Vente à emporter</flux:button>

        <flux:spacer />

        @if ($this->cashSession)
            <flux:badge color="green" icon="papi-piggy-bank">Caisse ouverte depuis {{ $this->cashSession->opened_at->format('H:i') }}</flux:badge>
        @else
            <flux:button size="sm" variant="danger" icon="papi-lock" :href="route('pos.session')" wire:navigate>Ouvrir la caisse</flux:button>
        @endif
    </div>

    <div class="grid min-h-0 flex-1 grid-cols-1 lg:grid-cols-[minmax(0,1fr)_400px]">
        {{-- Catalogue --}}
        <section class="flex min-h-0 min-w-0 flex-col bg-zinc-50 dark:bg-zinc-800">
            <div class="space-y-3 p-4">
                <flux:input wire:model.live.debounce.250ms="search" icon="papi-search" placeholder="Rechercher un produit ou un code…" clearable />
                <div class="flex gap-2 overflow-x-auto pb-1">
                    <flux:button size="sm" :variant="$categoryId === null ? 'primary' : 'outline'" wire:click="$set('categoryId', null)">Tout</flux:button>
                    @foreach ($this->categories as $category)
                        <flux:button size="sm" :variant="$categoryId === $category->id ? 'primary' : 'outline'" wire:click="$set('categoryId', {{ $category->id }})" wire:key="cat-{{ $category->id }}">{{ $category->name }}</flux:button>
                    @endforeach
                </div>
            </div>
            <div class="min-h-0 flex-1 overflow-y-auto px-4 pb-4">
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-4 2xl:grid-cols-5">
                    @forelse ($this->products as $product)
                        <button type="button" wire:key="p-{{ $product->id }}" wire:click="addProduct({{ $product->id }})"
                            class="group relative flex min-h-28 flex-col justify-between rounded-xl border border-zinc-200 bg-white p-3 text-left shadow-xs transition hover:-translate-y-0.5 hover:border-brand-400 hover:shadow-md active:scale-[.98] dark:border-zinc-700 dark:bg-zinc-900">
                            <span class="absolute inset-x-0 top-0 h-1 rounded-t-xl bg-{{ $product->category?->color ?? 'zinc' }}-500"></span>
                            <span class="text-sm font-semibold leading-tight text-zinc-800 dark:text-white">{{ $product->name }}</span>
                            <span class="mt-2 flex items-end justify-between gap-2">
                                <span class="text-base font-bold text-brand-600 dark:text-brand-400">{{ money($product->price) }}</span>
                                @if ($product->track_stock)
                                    <span @class(['text-xs', 'text-red-600 font-semibold' => $product->isLowStock(), 'text-zinc-400' => ! $product->isLowStock()])>{{ qty($product->stock_quantity) }}</span>
                                @endif
                            </span>
                        </button>
                    @empty
                        <div class="col-span-full py-16 text-center text-zinc-500">Aucun produit trouvé.</div>
                    @endforelse
                </div>
            </div>
        </section>

        {{-- Ticket en cours --}}
        <aside class="flex min-h-0 flex-col border-s border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
            @if ($order = $this->order)
                <div class="flex items-start justify-between gap-2 border-b border-zinc-200 p-4 dark:border-zinc-700">
                    <div>
                        <flux:heading size="lg">{{ $order->reference() }}</flux:heading>
                        <flux:text class="text-xs">{{ $order->type->label() }} · ouverte à {{ $order->created_at->format('H:i') }}</flux:text>
                    </div>
                    <div class="flex items-center gap-1">
                        <flux:badge size="sm" :color="$order->payment_status->color()">{{ $order->payment_status->label() }}</flux:badge>
                        <flux:dropdown align="end">
                            <flux:button size="sm" variant="ghost" icon="ellipsis-vertical" />
                            <flux:menu>
                                <flux:menu.item icon="printer" :href="route('print.order', $order)" target="_blank">Bon de commande (cuisine)</flux:menu.item>
                                <flux:menu.item icon="papi-paper" :href="route('print.receipt', $order)" target="_blank">Note / pré-addition</flux:menu.item>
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

                <div class="min-h-0 flex-1 divide-y divide-zinc-100 overflow-y-auto dark:divide-zinc-800">
                    @forelse ($order->items as $item)
                        <div class="flex items-center gap-3 px-4 py-2.5" wire:key="item-{{ $item->id }}">
                            <div class="min-w-0 flex-1">
                                <div class="truncate text-sm font-medium text-zinc-800 dark:text-white">{{ $item->name }}</div>
                                <div class="text-xs text-zinc-500">{{ money($item->unit_price) }} / u</div>
                            </div>
                            <div class="flex items-center gap-1">
                                <flux:button size="xs" icon="papi-minus" wire:click="decrement({{ $item->id }})" aria-label="Retirer un" />
                                <span class="w-8 text-center text-sm font-semibold">{{ qty($item->quantity) }}</span>
                                <flux:button size="xs" icon="papi-plus" wire:click="increment({{ $item->id }})" aria-label="Ajouter un" />
                            </div>
                            <div class="w-24 text-right text-sm font-semibold">{{ money($item->total) }}</div>
                            <flux:button size="xs" variant="ghost" icon="papi-trash" wire:click="removeItem({{ $item->id }})" aria-label="Supprimer" />
                        </div>
                    @empty
                        <div class="flex h-full flex-col items-center justify-center gap-2 p-8 text-center text-zinc-400">
                            <flux:icon.papi-cutlery class="size-10" />
                            <p class="text-sm">Touchez un produit pour l'ajouter.</p>
                        </div>
                    @endforelse
                </div>

                <div class="space-y-1 border-t border-zinc-200 p-4 text-sm dark:border-zinc-700">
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
                    <flux:button variant="primary" class="mt-3 h-14 w-full text-lg" icon="banknotes" wire:click="openPayment" :disabled="$order->items->isEmpty()">
                        Encaisser
                    </flux:button>
                </div>
            @else
                <div class="flex flex-1 flex-col items-center justify-center gap-4 p-8 text-center">
                    <x-app-logo-icon class="size-16 opacity-90" />
                    <flux:heading size="lg">Aucune commande sélectionnée</flux:heading>
                    <flux:text>Choisissez une table ou démarrez une vente à emporter. Toucher un produit crée aussi une vente à emporter.</flux:text>
                    <flux:modal.trigger name="tables">
                        <flux:button variant="primary" icon="papi-chair">Choisir une table</flux:button>
                    </flux:modal.trigger>
                </div>
            @endif
        </aside>
    </div>

    {{-- Plan de salle --}}
    <flux:modal name="tables" class="w-full max-w-4xl">
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">Plan de salle</flux:heading>
                <flux:text>Les tables en orange ont une commande en cours.</flux:text>
            </div>
            @forelse ($this->rooms as $room)
                <div wire:key="room-{{ $room->id }}">
                    <flux:heading class="mb-2">{{ $room->name }}</flux:heading>
                    <div class="grid grid-cols-3 gap-2 sm:grid-cols-5 md:grid-cols-6">
                        @foreach ($room->tables as $table)
                            @php $open = $table->openOrder; @endphp
                            <button type="button" wire:key="t-{{ $table->id }}" wire:click="selectTable({{ $table->id }})"
                                @class([
                                    'flex aspect-square flex-col items-center justify-center rounded-xl border-2 p-2 text-center transition hover:scale-105',
                                    'border-brand-500 bg-brand-50 text-brand-800 dark:bg-brand-900/40 dark:text-brand-200' => $open,
                                    'border-zinc-200 bg-white text-zinc-700 dark:border-zinc-600 dark:bg-zinc-800 dark:text-zinc-200' => ! $open,
                                    'ring-2 ring-offset-2 ring-brand-600' => $open && $open->id === $orderId,
                                ])>
                                <span class="text-lg font-bold">{{ $table->name }}</span>
                                <span class="text-xs">{{ $open ? money($open->total) : $table->seats.' places' }}</span>
                            </button>
                        @endforeach
                    </div>
                </div>
            @empty
                <flux:callout icon="papi-info">Aucune salle n'est configurée. Un gérant peut en créer dans « Salles & tables ».</flux:callout>
            @endforelse

            @if ($this->openTakeaways->isNotEmpty())
                <div>
                    <flux:heading class="mb-2">Ventes à emporter en cours</flux:heading>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($this->openTakeaways as $takeaway)
                            <flux:button size="sm" wire:click="loadOrder({{ $takeaway->id }})" wire:key="tk-{{ $takeaway->id }}">{{ $takeaway->reference() }} · {{ money($takeaway->total) }}</flux:button>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </flux:modal>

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
