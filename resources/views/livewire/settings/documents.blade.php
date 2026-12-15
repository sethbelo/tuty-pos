<form wire:submit="save" class="space-y-8">
    <x-settings.section icon="papi-paper" title="Reçus de caisse" description="Tickets imprimés à l'encaissement (58 mm, 80 mm) ou en A4.">
        <flux:radio.group wire:model="receipt_format" label="Format par défaut" variant="segmented" class="max-w-md">
            <flux:radio value="58" label="Ticket 58 mm" />
            <flux:radio value="80" label="Ticket 80 mm" />
            <flux:radio value="a4" label="A4" />
        </flux:radio.group>
        <flux:switch wire:model="receipt_show_logo" label="Afficher le logo sur les documents" />
        <flux:textarea wire:model="receipt_header" label="En-tête" rows="2" placeholder="Ex. : Cuisine maison · Ouvert 7j/7" />
        <flux:textarea wire:model="receipt_footer" label="Pied de page" rows="2" placeholder="Ex. : Merci de votre visite !" />
        <flux:textarea wire:model="receipt_legal" label="Mentions légales" rows="3" placeholder="Ex. : Prix TTC. Marchandises ni reprises ni échangées." />
        @if ($sampleClosed)
            <div class="flex flex-wrap items-center gap-2">
                <flux:text size="sm">Aperçu avec la dernière vente :</flux:text>
                @foreach (['58' => '58 mm', '80' => '80 mm', 'a4' => 'A4'] as $f => $l)
                    <flux:button size="sm" icon="papi-eye" :href="route('print.receipt', ['order' => $sampleClosed, 'format' => $f])" target="_blank">{{ $l }}</flux:button>
                @endforeach
            </div>
        @endif
    </x-settings.section>

    <x-settings.section icon="papi-newspaper" title="Numérotation" description="Les numéros reprennent celui de la commande, précédé du préfixe.">
        <div class="grid gap-5 @lg:grid-cols-3">
            <flux:input wire:model.live.debounce.300ms="invoice.invoice_prefix" label="Préfixe des factures" placeholder="FAC-" />
            <flux:input wire:model.live.debounce.300ms="invoice.quote_prefix" label="Préfixe des devis" placeholder="DEV-" />
            <flux:input wire:model.live.debounce.300ms="invoice.number_padding" type="number" min="1" max="10" label="Nombre de chiffres" />
        </div>
        <div class="flex flex-wrap gap-2">
            <flux:badge icon="papi-paper">Facture : {{ $invoiceExample }}</flux:badge>
            <flux:badge icon="papi-newspaper">Devis : {{ $quoteExample }}</flux:badge>
        </div>
    </x-settings.section>

    <x-settings.section icon="papi-card" title="Factures" description="Facture A4 éditée pour une vente clôturée.">
        <flux:textarea wire:model="invoice.payment_terms" label="Conditions de paiement" rows="2" placeholder="Ex. : Paiement à 30 jours." />
        <flux:textarea wire:model="invoice.bank_details" label="Coordonnées bancaires" rows="3" placeholder="Banque, titulaire, n° de compte, Mobile Money…" />
        <flux:textarea wire:model="invoice.invoice_notes" label="Note en bas de facture" rows="2" />
        <flux:switch wire:model="invoice.show_signature" label="Ajouter un cadre de signature et cachet" />
        @if ($sampleClosed)
            <flux:button size="sm" icon="papi-eye" :href="route('print.invoice', $sampleClosed)" target="_blank">Aperçu d'une facture</flux:button>
        @endif
    </x-settings.section>

    <x-settings.section icon="papi-pen-alt" title="Devis" description="Devis A4 édité pour une commande en cours, avant paiement.">
        <flux:input wire:model="invoice.quote_validity_days" type="number" min="1" max="365" label="Durée de validité (jours)" class="max-w-xs" />
        <flux:textarea wire:model="invoice.quote_notes" label="Note en bas de devis" rows="2" />
        @if ($sampleOpen)
            <flux:button size="sm" icon="papi-eye" :href="route('print.quote', $sampleOpen)" target="_blank">Aperçu d'un devis</flux:button>
        @endif
    </x-settings.section>

    <x-settings.actions />
</form>
