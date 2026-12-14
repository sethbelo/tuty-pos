<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl">Commandes du jour</flux:heading>
            <flux:text>{{ auth()->user()->hasRole(\App\Enums\Role::Manager) ? 'Toutes les commandes de l\'établissement.' : 'Vos commandes de la journée.' }}</flux:text>
        </div>
        <flux:radio.group wire:model.live="status" variant="segmented">
            <flux:radio value="open" label="En cours" />
            <flux:radio value="closed" label="Clôturées" />
            <flux:radio value="cancelled" label="Annulées" />
            <flux:radio value="all" label="Toutes" />
        </flux:radio.group>
    </div>

    <flux:table>
        <flux:table.columns>
            <flux:table.column>Commande</flux:table.column>
            <flux:table.column>Table</flux:table.column>
            <flux:table.column>Heure</flux:table.column>
            <flux:table.column>Statut</flux:table.column>
            <flux:table.column>Paiement</flux:table.column>
            <flux:table.column align="end">Total</flux:table.column>
            <flux:table.column align="end">Actions</flux:table.column>
        </flux:table.columns>
        <flux:table.rows>
            @forelse ($orders as $order)
                <flux:table.row :key="$order->id">
                    <flux:table.cell class="font-semibold">{{ $order->reference() }}</flux:table.cell>
                    <flux:table.cell>{{ $order->table ? $order->table->room->name.' · '.$order->table->name : $order->type->label() }}</flux:table.cell>
                    <flux:table.cell>{{ $order->created_at->format('H:i') }}</flux:table.cell>
                    <flux:table.cell><flux:badge size="sm" :color="$order->status->color()">{{ $order->status->label() }}</flux:badge></flux:table.cell>
                    <flux:table.cell><flux:badge size="sm" :color="$order->payment_status->color()">{{ $order->payment_status->label() }}</flux:badge></flux:table.cell>
                    <flux:table.cell align="end" class="font-semibold">{{ money($order->total) }}</flux:table.cell>
                    <flux:table.cell align="end">
                        @if ($order->isOpen())
                            <flux:button size="sm" variant="primary" :href="route('pos', ['commande' => $order->id])" wire:navigate>Reprendre</flux:button>
                        @endif
                        <flux:button size="sm" variant="ghost" icon="printer" :href="route('print.receipt', $order)" target="_blank" aria-label="Imprimer" />
                    </flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row><flux:table.cell colspan="7" class="py-10 text-center text-zinc-500">Aucune commande.</flux:table.cell></flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>
</div>
