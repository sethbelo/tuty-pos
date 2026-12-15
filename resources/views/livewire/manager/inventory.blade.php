<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl">Inventaire & stock</flux:heading>
            <flux:text>Catalogue des produits, niveaux de stock, entrées, pertes et inventaire physique.</flux:text>
        </div>
        <div class="flex gap-2">
            <flux:dropdown>
                <flux:button icon="printer" icon:trailing="chevron-down">Rapport d'inventaire</flux:button>
                <flux:menu>
                    <flux:menu.item :href="route('print.inventory', ['format' => 'a4'])" target="_blank">État du stock (A4)</flux:menu.item>
                    <flux:menu.item :href="route('print.inventory', ['format' => 'a4', 'sheet' => 1])" target="_blank">Fiche de comptage (A4)</flux:menu.item>
                    <flux:menu.item :href="route('print.inventory', ['format' => '80'])" target="_blank">État du stock (80 mm)</flux:menu.item>
                </flux:menu>
            </flux:dropdown>
            @can('stock.manage')
                <flux:button variant="primary" icon="papi-plus" wire:click="create">Nouveau produit</flux:button>
            @endcan
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat label="Produits actifs" :value="$productCount" icon="papi-archive" />
        <x-stat label="Sous le seuil d'alerte" :value="$lowCount" icon="papi-alert-triangle" :accent="$lowCount > 0" />
        <x-stat label="Valeur du stock (coût)" :value="money($stockValue)" icon="papi-piggy-bank" />
        <x-stat label="Valeur du stock (vente)" :value="money($retailValue)" icon="papi-tag" />
    </div>

    <div class="flex flex-wrap items-end gap-3">
        <flux:input wire:model.live.debounce.300ms="search" placeholder="Rechercher…" icon="papi-search" class="max-w-xs" />
        <flux:select wire:model.live="category" class="max-w-xs">
            <flux:select.option value="">Toutes les catégories</flux:select.option>
            @foreach ($categories as $c)<flux:select.option :value="$c->id">{{ $c->name }}</flux:select.option>@endforeach
        </flux:select>
        <flux:switch wire:model.live="lowOnly" label="Alertes uniquement" />
    </div>

    <flux:table :paginate="$products">
        <flux:table.columns>
            <flux:table.column>Produit</flux:table.column>
            <flux:table.column>Catégorie</flux:table.column>
            <flux:table.column align="end">Prix</flux:table.column>
            <flux:table.column align="end">Coût</flux:table.column>
            <flux:table.column align="end">Stock</flux:table.column>
            <flux:table.column align="end">Seuil</flux:table.column>
            <flux:table.column align="end">Actions</flux:table.column>
        </flux:table.columns>
        <flux:table.rows>
            @forelse ($products as $p)
                <flux:table.row :key="$p->id" @class(['opacity-50' => ! $p->is_active])>
                    <flux:table.cell>
                        <div class="font-medium">{{ $p->name }}</div>
                        <div class="text-xs text-zinc-500">{{ $p->sku ?: '—' }}{{ $p->is_active ? '' : ' · inactif' }}</div>
                    </flux:table.cell>
                    <flux:table.cell>{{ $p->category?->name ?? '—' }}</flux:table.cell>
                    <flux:table.cell align="end">{{ money($p->price) }}</flux:table.cell>
                    <flux:table.cell align="end">{{ money($p->cost) }}</flux:table.cell>
                    <flux:table.cell align="end">
                        @if ($p->track_stock)
                            <flux:badge size="sm" :color="$p->isLowStock() ? 'red' : 'green'">{{ qty($p->stock_quantity) }} {{ $p->unit }}</flux:badge>
                        @else
                            <span class="text-xs text-zinc-400">non suivi</span>
                        @endif
                    </flux:table.cell>
                    <flux:table.cell align="end">{{ $p->track_stock ? qty($p->alert_threshold) : '—' }}</flux:table.cell>
                    <flux:table.cell align="end">
                        @can('stock.manage')
                        <flux:dropdown align="end">
                            <flux:button size="sm" variant="ghost" icon="ellipsis-horizontal" />
                            <flux:menu>
                                <flux:menu.item icon="papi-pen" wire:click="edit({{ $p->id }})">Modifier</flux:menu.item>
                                @if ($p->track_stock)
                                    <flux:menu.item icon="papi-arrow-right-down" wire:click="openMovement({{ $p->id }}, 'in')">Entrée de stock</flux:menu.item>
                                    <flux:menu.item icon="papi-arrow-right-up" wire:click="openMovement({{ $p->id }}, 'out')">Sortie / perte</flux:menu.item>
                                    <flux:menu.item icon="papi-check-circle" wire:click="openMovement({{ $p->id }}, 'adjustment')">Inventaire (quantité comptée)</flux:menu.item>
                                    <flux:menu.item icon="papi-list" :href="route('manager.movements', ['product' => $p->id])" wire:navigate>Historique</flux:menu.item>
                                @endif
                                @if ($p->is_active)
                                    <flux:menu.separator />
                                    <flux:menu.item icon="papi-trash" variant="danger" wire:click="delete({{ $p->id }})" wire:confirm="Désactiver ce produit ?">Désactiver</flux:menu.item>
                                @endif
                            </flux:menu>
                        </flux:dropdown>
                        @endcan
                    </flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row><flux:table.cell colspan="7" class="py-10 text-center text-zinc-500">Aucun produit.</flux:table.cell></flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>

    <flux:modal name="product" class="w-full max-w-2xl">
        <form wire:submit="save" class="space-y-4">
            <flux:heading size="lg">{{ $editingId ? 'Modifier le produit' : 'Nouveau produit' }}</flux:heading>
            <div class="grid gap-4 sm:grid-cols-2">
                <flux:input wire:model="name" label="Nom" required class="sm:col-span-2" />
                <flux:select wire:model="category_id" label="Catégorie">
                    <flux:select.option value="">Sans catégorie</flux:select.option>
                    @foreach ($categories as $c)<flux:select.option :value="$c->id">{{ $c->name }}</flux:select.option>@endforeach
                </flux:select>
                <flux:input wire:model="sku" label="Code / référence" />
                <flux:input wire:model="barcode" label="Code-barres / QR code" placeholder="Scannez ou saisissez le code" description="Lu par la douchette ou la caméra en caisse." />
                <flux:input wire:model="price" type="number" step="any" min="0" label="Prix de vente TTC" required />
                <flux:input wire:model="cost" type="number" step="any" min="0" label="Coût d'achat" />
                <flux:input wire:model="unit" label="Unité" placeholder="unité, bouteille, kg…" />
                <flux:input wire:model="alert_threshold" type="number" step="any" min="0" label="Seuil d'alerte" />
                @unless ($editingId)
                    <flux:input wire:model="stock_quantity" type="number" step="any" label="Stock initial" />
                @endunless
            </div>
            <div class="flex flex-wrap gap-6">
                <flux:switch wire:model="track_stock" label="Suivre le stock" />
                <flux:switch wire:model="is_active" label="Disponible à la vente" />
            </div>
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Annuler</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary">Enregistrer</flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal name="movement" class="w-full max-w-md">
        <form wire:submit="saveMovement" class="space-y-4">
            <flux:heading size="lg">
                {{ ['in' => 'Entrée de stock', 'out' => 'Sortie / perte', 'adjustment' => 'Inventaire physique'][$movementType] ?? '' }}
            </flux:heading>
            @if ($movementProduct)
                <flux:text>{{ $movementProduct->name }} · stock actuel : <strong>{{ qty($movementProduct->stock_quantity) }} {{ $movementProduct->unit }}</strong></flux:text>
            @endif
            <flux:input wire:model="movementQty" type="number" step="any" min="0" :label="$movementType === 'adjustment' ? 'Quantité comptée' : 'Quantité'" required />
            <flux:input wire:model="movementReason" label="Motif / fournisseur" placeholder="Facultatif" />
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Annuler</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary">Valider</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
