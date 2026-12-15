<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl">Suivi des ventes</flux:heading>
            <flux:text>Toutes les commandes, leur statut et leur règlement.</flux:text>
        </div>
        <flux:dropdown>
            <flux:button icon="printer" icon:trailing="chevron-down">Imprimer le rapport</flux:button>
            <flux:menu>
                <flux:menu.item :href="route('print.sales', $this->filters() + ['format' => 'a4'])" target="_blank">Format A4</flux:menu.item>
                <flux:menu.item :href="route('print.sales', $this->filters() + ['format' => '80'])" target="_blank">Ticket 80 mm</flux:menu.item>
                <flux:menu.item :href="route('print.sales', $this->filters() + ['format' => '58'])" target="_blank">Ticket 58 mm</flux:menu.item>
            </flux:menu>
        </flux:dropdown>
    </div>

    <div class="grid gap-3 sm:grid-cols-3 lg:grid-cols-6">
        <flux:input type="date" wire:model.live="from" label="Du" />
        <flux:input type="date" wire:model.live="to" label="Au" />
        <flux:select wire:model.live="status" label="Statut">
            <flux:select.option value="">Tous</flux:select.option>
            @foreach ($statuses as $s)<flux:select.option :value="$s->value">{{ $s->label() }}</flux:select.option>@endforeach
        </flux:select>
        <flux:select wire:model.live="payment" label="Paiement">
            <flux:select.option value="">Tous</flux:select.option>
            @foreach ($paymentStatuses as $s)<flux:select.option :value="$s->value">{{ $s->label() }}</flux:select.option>@endforeach
        </flux:select>
        <flux:select wire:model.live="cashier" label="Personnel">
            <flux:select.option value="">Tous</flux:select.option>
            @foreach ($cashiers as $c)<flux:select.option :value="$c->id">{{ $c->name }}</flux:select.option>@endforeach
        </flux:select>
        <flux:input wire:model.live.debounce.400ms="search" label="Recherche" placeholder="N° ou client" icon="papi-search" />
    </div>

    <div class="grid gap-4 sm:grid-cols-3">
        <x-stat label="Commandes (hors annulées)" :value="$totals->c" icon="papi-list" />
        <x-stat label="Montant total" :value="money($totals->total)" icon="papi-pie" accent />
        <x-stat label="Encaissé" :value="money($totals->paid)" icon="papi-card" :hint="'Reste : '.money($totals->total - $totals->paid)" />
    </div>

    <flux:table :paginate="$orders">
        <flux:table.columns>
            <flux:table.column>Commande</flux:table.column>
            <flux:table.column>Date</flux:table.column>
            <flux:table.column>Table / type</flux:table.column>
            <flux:table.column>Personnel</flux:table.column>
            <flux:table.column>Statut</flux:table.column>
            <flux:table.column>Paiement</flux:table.column>
            <flux:table.column align="end">Total</flux:table.column>
            <flux:table.column align="end">Payé</flux:table.column>
            <flux:table.column></flux:table.column>
        </flux:table.columns>
        <flux:table.rows>
            @forelse ($orders as $order)
                <flux:table.row :key="$order->id">
                    <flux:table.cell class="font-semibold"><flux:link :href="route('manager.orders.show', $order)" wire:navigate>{{ $order->reference() }}</flux:link></flux:table.cell>
                    <flux:table.cell>{{ $order->created_at->format('d/m/Y H:i') }}</flux:table.cell>
                    <flux:table.cell>{{ $order->table ? $order->table->room->name.' · '.$order->table->name : $order->type->label() }}</flux:table.cell>
                    <flux:table.cell>
                        {{ $order->user?->name }}
                        @if ($order->waiter && $order->waiter_id !== $order->user_id)<div class="text-xs text-zinc-500">Service : {{ $order->waiter->name }}</div>@endif
                    </flux:table.cell>
                    <flux:table.cell><flux:badge size="sm" :color="$order->status->color()">{{ $order->status->label() }}</flux:badge></flux:table.cell>
                    <flux:table.cell><flux:badge size="sm" :color="$order->payment_status->color()">{{ $order->payment_status->label() }}</flux:badge></flux:table.cell>
                    <flux:table.cell align="end" class="font-semibold">{{ money($order->total) }}</flux:table.cell>
                    <flux:table.cell align="end">{{ money($order->amount_paid) }}</flux:table.cell>
                    <flux:table.cell align="end"><flux:button size="sm" variant="ghost" icon="papi-eye" :href="route('manager.orders.show', $order)" wire:navigate aria-label="Détail" /></flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row><flux:table.cell colspan="9" class="py-10 text-center text-zinc-500">Aucune commande pour ces critères.</flux:table.cell></flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>
</div>
