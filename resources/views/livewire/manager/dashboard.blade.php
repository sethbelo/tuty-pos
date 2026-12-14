<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl">Tableau de bord</flux:heading>
            <flux:text>{{ now()->translatedFormat('l d F Y') }} · {{ auth()->user()->establishment->name }}</flux:text>
        </div>
        <div class="flex items-center gap-2">
            <flux:radio.group wire:model.live="days" variant="segmented" size="sm">
                <flux:radio :value="7" label="7 jours" />
                <flux:radio :value="30" label="30 jours" />
                <flux:radio :value="90" label="90 jours" />
            </flux:radio.group>
            <flux:button size="sm" icon="printer" :href="route('print.stats', ['from' => now()->subDays($days - 1)->toDateString(), 'to' => now()->toDateString(), 'format' => 'a4'])" target="_blank">Imprimer</flux:button>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat label="Ventes du jour" :value="money($todaySummary['revenue'])" icon="papi-pie" accent :hint="$todaySummary['orders'].' commande(s) clôturée(s)'" />
        <x-stat label="Panier moyen (jour)" :value="money($todaySummary['average'])" icon="papi-tag" />
        <x-stat label="Commandes en cours" :value="$openOrders" icon="papi-tasks" hint="Tables et ventes non clôturées" />
        <x-stat label="Reste à encaisser" :value="money($todaySummary['unpaid'])" icon="papi-alert-triangle" hint="Commandes impayées ou partielles" />
    </div>

    <div class="grid gap-4 sm:grid-cols-3">
        <x-stat :label="'CA sur '.$days.' jours'" :value="money($periodSummary['revenue'])" />
        <x-stat :label="'Commandes sur '.$days.' jours'" :value="$periodSummary['orders']" />
        <x-stat :label="'Encaissé sur '.$days.' jours'" :value="money($periodSummary['collected'])" />
    </div>

    <flux:card>
        <flux:heading>Ventes journalières</flux:heading>
        <flux:text class="mb-4">Chiffre d'affaires (barres) et nombre de commandes (ligne) par jour.</flux:text>
        <x-chart :config="$charts['daily']" height="h-80" />
    </flux:card>

    <div class="grid gap-6 xl:grid-cols-2">
        <flux:card>
            <div class="mb-4 flex items-start justify-between gap-2">
                <div>
                    <flux:heading>Ventes trimestrielles</flux:heading>
                    <flux:text>Comparaison avec l'année précédente.</flux:text>
                </div>
                <flux:select wire:model.live="year" size="sm" class="w-28">
                    @foreach ($years as $y)
                        <flux:select.option :value="$y">{{ $y }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>
            <x-chart :config="$charts['quarterly']" />
            <div class="mt-4 grid grid-cols-4 gap-2 text-center">
                @foreach ($quarters as $q => $data)
                    <div class="rounded-lg bg-zinc-50 p-2 dark:bg-zinc-700/40">
                        <div class="text-xs text-zinc-500">T{{ $q }}</div>
                        <div class="text-sm font-semibold">{{ money($data['revenue']) }}</div>
                    </div>
                @endforeach
            </div>
        </flux:card>
        <flux:card>
            <flux:heading>Moyens de paiement</flux:heading>
            <flux:text class="mb-4">Répartition des encaissements sur {{ $days }} jours.</flux:text>
            <x-chart :config="$charts['methods']" />
        </flux:card>
    </div>

    <div class="grid gap-6 xl:grid-cols-3">
        <flux:card class="xl:col-span-2">
            <flux:heading>Meilleures ventes</flux:heading>
            <flux:text class="mb-4">Produits les plus vendus (en chiffre d'affaires) sur {{ $days }} jours.</flux:text>
            <x-chart :config="$charts['top']" />
        </flux:card>
        <flux:card>
            <div class="mb-3 flex items-center justify-between">
                <flux:heading>Alertes de stock</flux:heading>
                <flux:link :href="route('manager.inventory')" wire:navigate class="text-sm">Inventaire</flux:link>
            </div>
            <div class="space-y-2">
                @forelse ($lowStock as $product)
                    <div class="flex items-center justify-between rounded-lg bg-red-50 px-3 py-2 text-sm dark:bg-red-900/20">
                        <span class="font-medium">{{ $product->name }}</span>
                        <flux:badge size="sm" color="red">{{ qty($product->stock_quantity) }} {{ $product->unit }}</flux:badge>
                    </div>
                @empty
                    <flux:text>Aucun produit sous le seuil d'alerte.</flux:text>
                @endforelse
            </div>
        </flux:card>
    </div>
</div>
