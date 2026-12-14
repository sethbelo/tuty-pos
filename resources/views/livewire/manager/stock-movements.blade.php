<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl">Mouvements de stock</flux:heading>
            <flux:text>Historique des entrées, ventes, pertes et ajustements.</flux:text>
        </div>
        <flux:button icon="printer" :href="route('print.movements', $this->filters() + ['format' => 'a4'])" target="_blank">Imprimer</flux:button>
    </div>

    <div class="grid gap-3 sm:grid-cols-4">
        <flux:input type="date" wire:model.live="from" label="Du" />
        <flux:input type="date" wire:model.live="to" label="Au" />
        <flux:select wire:model.live="type" label="Type">
            <flux:select.option value="">Tous</flux:select.option>
            @foreach ($types as $t)<flux:select.option :value="$t->value">{{ $t->label() }}</flux:select.option>@endforeach
        </flux:select>
        <flux:select wire:model.live="product" label="Produit">
            <flux:select.option value="">Tous</flux:select.option>
            @foreach ($products as $p)<flux:select.option :value="$p->id">{{ $p->name }}</flux:select.option>@endforeach
        </flux:select>
    </div>

    <flux:table :paginate="$movements">
        <flux:table.columns>
            <flux:table.column>Date</flux:table.column>
            <flux:table.column>Produit</flux:table.column>
            <flux:table.column>Type</flux:table.column>
            <flux:table.column align="end">Quantité</flux:table.column>
            <flux:table.column align="end">Stock après</flux:table.column>
            <flux:table.column>Motif</flux:table.column>
            <flux:table.column>Par</flux:table.column>
        </flux:table.columns>
        <flux:table.rows>
            @forelse ($movements as $m)
                <flux:table.row :key="$m->id">
                    <flux:table.cell>{{ $m->created_at->format('d/m/Y H:i') }}</flux:table.cell>
                    <flux:table.cell class="font-medium">{{ $m->product?->name }}</flux:table.cell>
                    <flux:table.cell><flux:badge size="sm" :color="$m->type->color()">{{ $m->type->label() }}</flux:badge></flux:table.cell>
                    <flux:table.cell align="end" @class(['font-semibold', 'text-green-700' => $m->quantity > 0, 'text-red-600' => $m->quantity < 0])>{{ $m->quantity > 0 ? '+' : '' }}{{ qty($m->quantity) }}</flux:table.cell>
                    <flux:table.cell align="end">{{ qty($m->balance_after) }}</flux:table.cell>
                    <flux:table.cell>{{ $m->reason }}</flux:table.cell>
                    <flux:table.cell>{{ $m->user?->name ?? '—' }}</flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row><flux:table.cell colspan="7" class="py-10 text-center text-zinc-500">Aucun mouvement.</flux:table.cell></flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>
</div>
