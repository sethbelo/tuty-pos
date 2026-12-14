<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl">Personnel</flux:heading>
            <flux:text>{{ auth()->user()->isAdmin() ? 'Administrateurs, gérants et caissiers de l\'établissement.' : 'En tant que gérant, vous gérez les comptes caisse.' }}</flux:text>
        </div>
        <flux:button variant="primary" icon="papi-plus" wire:click="create">Nouveau compte</flux:button>
    </div>

    <flux:table>
        <flux:table.columns>
            <flux:table.column>Nom</flux:table.column>
            <flux:table.column>Rôle</flux:table.column>
            <flux:table.column>Contact</flux:table.column>
            <flux:table.column>État</flux:table.column>
            <flux:table.column align="end">Ventes du jour</flux:table.column>
            <flux:table.column align="end"></flux:table.column>
        </flux:table.columns>
        <flux:table.rows>
            @foreach ($users as $u)
                <flux:table.row :key="$u->id">
                    <flux:table.cell>
                        <div class="flex items-center gap-3">
                            <flux:avatar size="sm" :initials="$u->initials()" />
                            <span class="font-medium">{{ $u->name }}{{ $u->id === auth()->id() ? ' (vous)' : '' }}</span>
                        </div>
                    </flux:table.cell>
                    <flux:table.cell><flux:badge size="sm" :color="$u->role->color()">{{ $u->role->label() }}</flux:badge></flux:table.cell>
                    <flux:table.cell><div class="text-sm">{{ $u->email }}</div><div class="text-xs text-zinc-500">{{ $u->phone }}</div></flux:table.cell>
                    <flux:table.cell><flux:badge size="sm" :color="$u->is_active ? 'green' : 'zinc'">{{ $u->is_active ? 'Actif' : 'Désactivé' }}</flux:badge></flux:table.cell>
                    <flux:table.cell align="end">{{ isset($sales[$u->id]) ? money($sales[$u->id]->total).' ('.$sales[$u->id]->c.')' : '—' }}</flux:table.cell>
                    <flux:table.cell align="end">
                        @if ($this->canManage($u))
                            <flux:button size="sm" variant="ghost" icon="papi-pen" wire:click="edit({{ $u->id }})" aria-label="Modifier" />
                            @if ($u->id !== auth()->id())
                                <flux:button size="sm" variant="ghost" :icon="$u->is_active ? 'papi-user-cross' : 'papi-user'" wire:click="toggleActive({{ $u->id }})" :aria-label="$u->is_active ? 'Désactiver' : 'Réactiver'" />
                            @endif
                        @endif
                    </flux:table.cell>
                </flux:table.row>
            @endforeach
        </flux:table.rows>
    </flux:table>

    <flux:modal name="staff" class="w-full max-w-lg">
        <form wire:submit="save" class="space-y-4">
            <flux:heading size="lg">{{ $editingId ? 'Modifier le compte' : 'Nouveau compte' }}</flux:heading>
            <flux:input wire:model="name" label="Nom complet" required />
            <div class="grid gap-4 sm:grid-cols-2">
                <flux:input wire:model="email" type="email" label="E-mail (identifiant)" required />
                <flux:input wire:model="phone" label="Téléphone" />
            </div>
            <flux:select wire:model="role" label="Rôle" :disabled="$editingId === auth()->id()">
                @foreach ($roles as $r)<flux:select.option :value="$r->value">{{ $r->label() }}</flux:select.option>@endforeach
            </flux:select>
            <flux:input wire:model="password" type="password" :label="$editingId ? 'Nouveau mot de passe (laisser vide pour conserver)' : 'Mot de passe'" viewable />
            @if ($editingId !== auth()->id())
                <flux:switch wire:model="is_active" label="Compte actif" />
            @endif
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Annuler</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary">Enregistrer</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
