<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl">Suivi des paiements</flux:heading>
            <flux:text>Encaissements par moyen de paiement et commandes restant à régler.</flux:text>
        </div>
        <flux:button icon="printer" :href="route('print.payments', $this->filters() + ['format' => 'a4'])" target="_blank">Imprimer le rapport</flux:button>
    </div>

    <flux:radio.group wire:model.live="tab" variant="segmented" class="max-w-md">
        <flux:radio value="payments" label="Encaissements" />
        <flux:radio value="outstanding" :label="'À régler ('.$outstandingCount.')'" />
    </flux:radio.group>

    @if ($tab === 'payments')
        <div class="grid gap-3 sm:grid-cols-3">
            <flux:input type="date" wire:model.live="from" label="Du" />
            <flux:input type="date" wire:model.live="to" label="Au" />
            <flux:select wire:model.live="method" label="Moyen de paiement">
                <flux:select.option value="">Tous</flux:select.option>
                @foreach ($methods as $m)<flux:select.option :value="$m->value">{{ $m->label() }}</flux:select.option>@endforeach
            </flux:select>
        </div>

        <div class="grid gap-3 sm:grid-cols-3 xl:grid-cols-6">
            <x-stat label="Total encaissé" :value="money($total)" accent />
            @foreach ($methods as $m)
                <x-stat :label="$m->label()" :value="money($byMethod[$m->value]->total ?? 0)" :icon="$m->icon()" :hint="($byMethod[$m->value]->c ?? 0).' paiement(s)'" />
            @endforeach
        </div>

        <flux:table :paginate="$payments">
            <flux:table.columns>
                <flux:table.column>Justificatif</flux:table.column>
                <flux:table.column>Date</flux:table.column>
                <flux:table.column>Commande</flux:table.column>
                <flux:table.column>Moyen</flux:table.column>
                <flux:table.column>Référence</flux:table.column>
                <flux:table.column>Encaissé par</flux:table.column>
                <flux:table.column align="end">Montant</flux:table.column>
                <flux:table.column></flux:table.column>
            </flux:table.columns>
            <flux:table.rows>
                @forelse ($payments as $p)
                    <flux:table.row :key="$p->id">
                        <flux:table.cell class="font-medium">{{ $p->reference() }}</flux:table.cell>
                        <flux:table.cell>{{ $p->created_at->format('d/m/Y H:i') }}</flux:table.cell>
                        <flux:table.cell><flux:link :href="route('manager.orders.show', $p->order_id)" wire:navigate>{{ $p->order->reference() }}</flux:link></flux:table.cell>
                        <flux:table.cell><flux:badge size="sm" :icon="$p->method->icon()">{{ $p->method->label() }}</flux:badge></flux:table.cell>
                        <flux:table.cell>{{ $p->reference ?: '—' }}</flux:table.cell>
                        <flux:table.cell>{{ $p->user->name }}</flux:table.cell>
                        <flux:table.cell align="end" class="font-semibold">{{ money($p->amount) }}</flux:table.cell>
                        <flux:table.cell align="end"><flux:button size="sm" variant="ghost" icon="printer" :href="route('print.payment', $p)" target="_blank" aria-label="Imprimer" /></flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row><flux:table.cell colspan="8" class="py-10 text-center text-zinc-500">Aucun paiement sur la période.</flux:table.cell></flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    @else
        <x-stat label="Total restant à encaisser" :value="money($outstandingTotal)" icon="papi-alert-triangle" accent class="max-w-sm" />

        <flux:table :paginate="$outstanding">
            <flux:table.columns>
                <flux:table.column>Commande</flux:table.column>
                <flux:table.column>Date</flux:table.column>
                <flux:table.column>Table / type</flux:table.column>
                <flux:table.column>Statut</flux:table.column>
                <flux:table.column>Paiement</flux:table.column>
                <flux:table.column align="end">Total</flux:table.column>
                <flux:table.column align="end">Payé</flux:table.column>
                <flux:table.column align="end">Reste</flux:table.column>
                <flux:table.column></flux:table.column>
            </flux:table.columns>
            <flux:table.rows>
                @forelse ($outstanding as $o)
                    <flux:table.row :key="$o->id">
                        <flux:table.cell class="font-semibold">{{ $o->reference() }}</flux:table.cell>
                        <flux:table.cell>{{ $o->created_at->format('d/m/Y H:i') }}</flux:table.cell>
                        <flux:table.cell>{{ $o->table ? $o->table->room->name.' · '.$o->table->name : $o->type->label() }}</flux:table.cell>
                        <flux:table.cell><flux:badge size="sm" :color="$o->status->color()">{{ $o->status->label() }}</flux:badge></flux:table.cell>
                        <flux:table.cell><flux:badge size="sm" :color="$o->payment_status->color()">{{ $o->payment_status->label() }}</flux:badge></flux:table.cell>
                        <flux:table.cell align="end">{{ money($o->total) }}</flux:table.cell>
                        <flux:table.cell align="end">{{ money($o->amount_paid) }}</flux:table.cell>
                        <flux:table.cell align="end" class="font-semibold text-red-600">{{ money($o->balance()) }}</flux:table.cell>
                        <flux:table.cell align="end"><flux:button size="sm" variant="primary" :href="route('manager.orders.show', $o)" wire:navigate>Régler</flux:button></flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row><flux:table.cell colspan="9" class="py-10 text-center text-zinc-500">Toutes les commandes sont réglées.</flux:table.cell></flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    @endif
</div>
