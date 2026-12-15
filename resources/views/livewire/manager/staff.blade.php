<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading :size="$embedded ? 'lg' : 'xl'">{{ $embedded ? 'Comptes utilisateurs' : 'Personnel' }}</flux:heading>
            <flux:text>{{ auth()->user()->isAdmin() ? 'Administrateurs, gérants et caissiers de l\'établissement.' : 'En tant que gérant, vous gérez les comptes caisse.' }}</flux:text>
        </div>
        <flux:button variant="primary" icon="papi-plus" wire:click="create">Ajouter un utilisateur</flux:button>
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
                            <flux:avatar size="sm" :initials="$u->initials()" :src="$u->avatarUrl()" />
                            <div>
                                <div class="font-medium">{{ $u->name }}{{ $u->id === auth()->id() ? ' (vous)' : '' }}</div>
                                @if ($u->job_title)<div class="text-xs text-zinc-500">{{ $u->job_title }}</div>@endif
                            </div>
                        </div>
                    </flux:table.cell>
                    <flux:table.cell>
                        <flux:badge size="sm" :color="$u->role->color()">{{ $u->role->label() }}</flux:badge>
                        @if (is_array($u->permissions))<flux:badge size="sm" color="zinc" icon="papi-lock" class="ms-1">Personnalisé</flux:badge>@endif
                    </flux:table.cell>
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

    <flux:modal name="staff" class="w-full max-w-xl">
        <form wire:submit="save" class="space-y-4">
            <flux:heading size="lg">{{ $editingId ? 'Modifier le compte' : 'Nouveau compte' }}</flux:heading>
            <flux:input wire:model="name" label="Nom complet" required />
            <div class="grid gap-4 sm:grid-cols-2">
                <flux:input wire:model="email" type="email" label="E-mail (identifiant)" required />
                <flux:input wire:model="phone" label="Téléphone" />
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <flux:select wire:model.live="role" label="Rôle" :disabled="$editingId === auth()->id()">
                    @foreach ($roles as $r)<flux:select.option :value="$r->value">{{ $r->label() }}</flux:select.option>@endforeach
                </flux:select>
                <flux:input wire:model="job_title" label="Poste" placeholder="Ex. : Serveur, Barman, Comptable…" />
            </div>

            @if ($role !== 'admin')
                <div class="space-y-3 rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
                    @if (auth()->user()->isAdmin())
                        <flux:switch wire:model.live="customPermissions" label="Personnaliser les permissions" description="Sinon, le compte suit les permissions de son rôle." />
                    @else
                        <flux:heading size="sm">Permissions du rôle</flux:heading>
                    @endif
                    <div class="grid gap-2 sm:grid-cols-2">
                        @foreach ($assignablePermissions as $permission)
                            <flux:checkbox wire:key="up-{{ $permission->value }}" wire:model="userPermissions" :value="$permission->value" :label="$permission->label()" :disabled="! $customPermissions || ! auth()->user()->isAdmin()" />
                        @endforeach
                    </div>
                </div>
            @else
                <flux:callout icon="papi-crown" color="orange">
                    <flux:callout.text>Un administrateur dispose de toutes les permissions.</flux:callout.text>
                </flux:callout>
            @endif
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
