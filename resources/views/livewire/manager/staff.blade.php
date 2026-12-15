<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading :size="$embedded ? 'lg' : 'xl'">{{ $embedded ? 'Comptes utilisateurs' : 'Personnel' }}</flux:heading>
            <flux:text>{{ auth()->user()->isAdmin() ? 'Administrateurs, gérants, caissiers, serveurs et cuisine de l\'établissement.' : 'En tant que gérant, vous gérez les comptes caisse, service et cuisine.' }}</flux:text>
        </div>
        <flux:button variant="primary" icon="papi-plus" wire:click="create">Ajouter un utilisateur</flux:button>
    </div>

    @php $pinUrl = route('service.pin', auth()->user()->establishment->slug); @endphp
    <flux:callout icon="papi-info">
        <flux:callout.heading>Connexion par code PIN</flux:callout.heading>
        <flux:callout.text>
            Sur la tablette ou le téléphone du service, ouvrez <a href="{{ $pinUrl }}" target="_blank" class="font-medium underline">{{ $pinUrl }}</a>.
            Serveurs, serveuses et cuisine s'y connectent avec leur code à 6 chiffres.
        </flux:callout.text>
    </flux:callout>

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
                        @if ($u->hasPin())<flux:badge size="sm" color="zinc" class="ms-1">PIN</flux:badge>@endif
                    </flux:table.cell>
                    <flux:table.cell><div class="text-sm">{{ $u->email }}</div><div class="text-xs text-zinc-500">{{ $u->phone }}</div></flux:table.cell>
                    <flux:table.cell><flux:badge size="sm" :color="$u->is_active ? 'green' : 'zinc'">{{ $u->is_active ? 'Actif' : 'Désactivé' }}</flux:badge></flux:table.cell>
                    <flux:table.cell align="end">{{ isset($sales[$u->id]) ? money($sales[$u->id]->total).' ('.$sales[$u->id]->c.')' : '—' }}</flux:table.cell>
                    <flux:table.cell align="end">
                        @if ($this->canManage($u))
                            <flux:button size="sm" variant="ghost" icon="papi-pen" wire:click="edit({{ $u->id }})" aria-label="Modifier" />
                            @if ($u->role->canHavePin())
                                <flux:tooltip :content="$u->hasPin() ? 'Nouveau code PIN' : 'Créer un code PIN'">
                                    <flux:button size="sm" variant="ghost" icon="key" wire:click="generatePin({{ $u->id }})" :wire:confirm="$u->hasPin() ? 'Remplacer le code PIN actuel ? L\'ancien ne fonctionnera plus.' : null" aria-label="Code PIN de {{ $u->name }}" />
                                </flux:tooltip>
                            @endif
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
                <flux:input wire:model="email" type="email" :label="in_array($role, ['waiter', 'kitchen'], true) ? 'E-mail (facultatif)' : 'E-mail (identifiant)'" :required="! in_array($role, ['waiter', 'kitchen'], true)" />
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
            @if (in_array($role, ['waiter', 'kitchen'], true))
                <flux:callout icon="papi-info" color="sky">
                    <flux:callout.text>Ce compte se connecte avec un code PIN à 6 chiffres, généré à l'enregistrement. Le mot de passe est facultatif.</flux:callout.text>
                </flux:callout>
            @endif
            <flux:input wire:model="password" type="password" :label="$editingId ? 'Nouveau mot de passe (laisser vide pour conserver)' : (in_array($role, ['waiter', 'kitchen'], true) ? 'Mot de passe (facultatif)' : 'Mot de passe')" viewable />
            @if ($editingId !== auth()->id())
                <flux:switch wire:model="is_active" label="Compte actif" />
            @endif
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Annuler</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary">Enregistrer</flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal name="pin" class="w-full max-w-sm" :dismissible="false" x-on:close="$wire.closePin()">
        <div class="space-y-4 text-center">
            <flux:heading size="lg">Code PIN de {{ $revealedFor }}</flux:heading>
            <div class="font-mono text-4xl font-bold tracking-[0.4em] text-zinc-900 dark:text-white" aria-label="Code PIN">{{ $revealedPin }}</div>
            <flux:text>Communiquez ce code à la personne. Il ne sera plus affiché : en cas d'oubli, générez-en un nouveau.</flux:text>
            <flux:button variant="primary" class="w-full" wire:click="closePin">C'est noté</flux:button>
        </div>
    </flux:modal>
</div>
