<form wire:submit="save" class="space-y-8">
    <x-settings.section icon="papi-pillar" title="Identité" description="Nom et raison sociale affichés sur l'interface et les documents imprimés.">
        <div class="grid gap-5 @lg:grid-cols-2">
            <flux:input wire:model="name" label="Nom commercial" required />
            <flux:input wire:model="legal_name" label="Raison sociale" />
        </div>
    </x-settings.section>

    <x-settings.section icon="papi-map-pin" title="Coordonnées" description="Adresse et contacts imprimés en tête des reçus, factures et devis.">
        <div class="grid gap-5 @lg:grid-cols-2">
            <flux:input wire:model="address" label="Adresse" icon="papi-map-pin" />
            <flux:input wire:model="city" label="Ville" />
            <flux:input wire:model="phone" type="tel" label="Téléphone" icon="papi-phone" />
            <flux:input wire:model="email" type="email" label="E-mail" icon="papi-mail" />
        </div>
    </x-settings.section>

    <x-settings.section icon="papi-paper" title="Informations légales" description="Identifiants fiscaux obligatoires sur les factures.">
        <div class="grid gap-5 @lg:grid-cols-2">
            <flux:input wire:model="tax_id" label="N° d'identification fiscale (NIF)" />
            <flux:input wire:model="registry_number" label="N° RCCM / registre du commerce" />
        </div>
    </x-settings.section>

    <x-settings.section icon="papi-gallery" title="Logo" description="Imprimé sur les documents si l'option est activée dans « Reçus, factures & devis ».">
        <div class="flex flex-wrap items-center gap-6">
            <div class="flex size-28 items-center justify-center overflow-hidden rounded-xl border border-dashed border-zinc-300 bg-zinc-50 p-2 dark:border-zinc-600 dark:bg-zinc-800">
                @if ($logo && method_exists($logo, 'temporaryUrl'))
                    <img src="{{ $logo->temporaryUrl() }}" alt="Aperçu du logo" class="max-h-full max-w-full object-contain">
                @elseif ($establishment->logo_path)
                    <img src="{{ $establishment->logoUrl() }}" alt="Logo de l'établissement" class="max-h-full max-w-full object-contain">
                @else
                    <span class="text-center text-xs text-zinc-400">Aucun logo</span>
                @endif
            </div>
            <div class="space-y-2">
                <flux:input type="file" wire:model="logo" label="Logo (PNG, JPG, SVG ou WebP — 1 Mo max)" accept="image/*" />
                @if ($establishment->logo_path)
                    <flux:button size="sm" variant="ghost" icon="papi-trash" wire:click="removeLogo" wire:confirm="Supprimer le logo ?">Supprimer le logo</flux:button>
                @endif
            </div>
        </div>
    </x-settings.section>

    <x-settings.actions />
</form>
