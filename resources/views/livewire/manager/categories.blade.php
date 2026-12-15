<div class="max-w-3xl space-y-6">
    <div class="flex items-end justify-between gap-4">
        <div>
            <flux:heading size="xl">Catégories</flux:heading>
            <flux:text>Organisez les produits affichés en caisse.</flux:text>
        </div>
        <flux:button variant="primary" icon="papi-plus" wire:click="create">Nouvelle catégorie</flux:button>
    </div>

    <div class="divide-y divide-zinc-200 rounded-xl border border-zinc-200 dark:divide-zinc-700 dark:border-zinc-700">
        @forelse ($categories as $c)
            <div class="flex items-center gap-3 px-4 py-3" wire:key="c-{{ $c->id }}">
                <span class="size-4 rounded-full bg-{{ $c->color }}-500"></span>
                <div class="flex-1">
                    <div class="flex items-center gap-2 font-medium">{{ $c->name }}
                        @if ($c->sends_to_kitchen)<flux:badge size="sm" color="sky" icon="papi-cutlery">Cuisine</flux:badge>@endif
                    </div>
                    <div class="text-xs text-zinc-500">{{ $c->products_count }} produit(s) · ordre {{ $c->position }}</div>
                </div>
                <flux:button size="sm" variant="ghost" icon="papi-pen" wire:click="edit({{ $c->id }})" aria-label="Modifier" />
                <flux:button size="sm" variant="ghost" icon="papi-trash" wire:click="delete({{ $c->id }})" wire:confirm="Supprimer cette catégorie ?" aria-label="Supprimer" />
            </div>
        @empty
            <div class="p-8 text-center text-zinc-500">Aucune catégorie.</div>
        @endforelse
    </div>

    <flux:modal name="category" class="w-full max-w-md">
        <form wire:submit="save" class="space-y-4">
            <flux:heading size="lg">{{ $editingId ? 'Modifier la catégorie' : 'Nouvelle catégorie' }}</flux:heading>
            <flux:input wire:model="name" label="Nom" required />
            <flux:input wire:model="position" type="number" min="0" label="Ordre d'affichage" />
            <flux:switch wire:model="sends_to_kitchen" label="Envoyée en cuisine" description="Les articles de cette catégorie partent en cuisine dès l'envoi de la commande, et attendent la validation de la cuisine." />
            <div>
                <flux:label>Couleur</flux:label>
                <div class="mt-2 flex flex-wrap gap-2">
                    @foreach ($colors as $col)
                        <button type="button" wire:click="$set('color', '{{ $col }}')" @class(['size-8 rounded-full bg-'.$col.'-500', 'ring-2 ring-offset-2 ring-zinc-900 dark:ring-white' => $color === $col]) aria-label="{{ $col }}"></button>
                    @endforeach
                </div>
            </div>
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Annuler</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary">Enregistrer</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
