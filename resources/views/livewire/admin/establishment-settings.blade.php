<div class="max-w-5xl space-y-6">
    <div>
        <flux:heading size="xl">Établissement & reçus</flux:heading>
        <flux:text>Identité de l'établissement, devise, taxes et personnalisation des reçus imprimés.</flux:text>
    </div>

    <form wire:submit="save" class="space-y-6">
        <flux:card class="space-y-4">
            <flux:heading size="lg">Identité</flux:heading>
            <div class="grid gap-4 sm:grid-cols-2">
                <flux:input wire:model="name" label="Nom commercial" required />
                <flux:input wire:model="legal_name" label="Raison sociale" />
                <flux:input wire:model="address" label="Adresse" />
                <flux:input wire:model="city" label="Ville" />
                <flux:input wire:model="phone" label="Téléphone" />
                <flux:input wire:model="email" type="email" label="E-mail" />
                <flux:input wire:model="tax_id" label="N° d'identification fiscale (NIF)" />
                <flux:input wire:model="registry_number" label="N° RCCM / registre du commerce" />
            </div>
        </flux:card>

        <flux:card class="space-y-4">
            <flux:heading size="lg">Devise et taxes</flux:heading>
            <div class="grid gap-4 sm:grid-cols-3">
                <flux:input wire:model="currency" label="Devise affichée" placeholder="FC, FCFA, $, €…" />
                <flux:select wire:model="currency_decimals" label="Décimales">
                    <flux:select.option value="0">0 (ex. 1 500 FC)</flux:select.option>
                    <flux:select.option value="2">2 (ex. 15,50 €)</flux:select.option>
                </flux:select>
                <flux:input wire:model="tax_rate" type="number" step="0.01" min="0" max="100" label="Taxe incluse dans les prix (%)" description="0 pour ne pas afficher de taxe." />
            </div>
        </flux:card>

        <flux:card class="space-y-4">
            <flux:heading size="lg">Reçus</flux:heading>
            <div class="flex flex-wrap items-center gap-6">
                <div class="flex size-28 items-center justify-center overflow-hidden rounded-xl border border-dashed border-zinc-300 bg-zinc-50 p-2 dark:border-zinc-600 dark:bg-zinc-800">
                    @if ($logo && method_exists($logo, 'temporaryUrl'))
                        <img src="{{ $logo->temporaryUrl() }}" alt="Aperçu du logo" class="max-h-full max-w-full object-contain">
                    @elseif ($establishment->logo_path)
                        <img src="{{ $establishment->logoUrl() }}" alt="Logo" class="max-h-full max-w-full object-contain">
                    @else
                        <span class="text-center text-xs text-zinc-400">Aucun logo</span>
                    @endif
                </div>
                <div class="space-y-2">
                    <flux:input type="file" wire:model="logo" label="Logo (PNG, JPG, SVG — 1 Mo max)" accept="image/*" />
                    @if ($establishment->logo_path)
                        <flux:button size="sm" variant="ghost" icon="papi-trash" wire:click="removeLogo" wire:confirm="Supprimer le logo ?">Supprimer le logo</flux:button>
                    @endif
                </div>
            </div>
            <flux:switch wire:model="receipt_show_logo" label="Afficher le logo sur les reçus" />
            <flux:textarea wire:model="receipt_header" label="En-tête du reçu" rows="2" placeholder="Ex. : Cuisine maison · Ouvert 7j/7" />
            <flux:textarea wire:model="receipt_footer" label="Pied de page" rows="2" placeholder="Ex. : Merci de votre visite !" />
            <flux:textarea wire:model="receipt_legal" label="Mentions légales" rows="3" placeholder="Ex. : Prix TTC. Marchandises ni reprises ni échangées." />
            <flux:radio.group wire:model="receipt_format" label="Format par défaut" variant="segmented" class="max-w-md">
                <flux:radio value="58" label="Ticket 58 mm" />
                <flux:radio value="80" label="Ticket 80 mm" />
                <flux:radio value="a4" label="A4" />
            </flux:radio.group>
            @if ($sampleOrder)
                <div class="flex flex-wrap items-center gap-2">
                    <flux:text>Aperçu avec la dernière vente :</flux:text>
                    <flux:button size="sm" icon="printer" :href="route('print.receipt', ['order' => $sampleOrder, 'format' => '58'])" target="_blank">58 mm</flux:button>
                    <flux:button size="sm" icon="printer" :href="route('print.receipt', ['order' => $sampleOrder, 'format' => '80'])" target="_blank">80 mm</flux:button>
                    <flux:button size="sm" icon="printer" :href="route('print.receipt', ['order' => $sampleOrder, 'format' => 'a4'])" target="_blank">A4</flux:button>
                </div>
            @endif
        </flux:card>

        <div class="flex justify-end">
            <flux:button type="submit" variant="primary" icon="papi-check">Enregistrer</flux:button>
        </div>
    </form>
</div>
