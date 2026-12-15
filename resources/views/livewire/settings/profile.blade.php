@php use App\Enums\Role; @endphp
<form wire:submit="save" class="space-y-8">
    <div class="flex flex-wrap items-center gap-5 rounded-2xl bg-zinc-50 p-5 dark:bg-zinc-900">
        @if ($avatar && method_exists($avatar, 'temporaryUrl'))
            <img src="{{ $avatar->temporaryUrl() }}" alt="Aperçu de la photo" class="size-20 rounded-full object-cover">
        @else
            <flux:avatar size="xl" circle :src="$user->avatarUrl()" :initials="$user->initials()" class="size-20! text-2xl" />
        @endif
        <div class="min-w-0">
            <div class="text-lg font-semibold text-zinc-900 dark:text-white">{{ $user->name }}</div>
            <div class="text-sm text-zinc-500">{{ $user->job_title ?: 'Aucun poste renseigné' }} · {{ $user->establishment?->name }}</div>
            <div class="mt-2 flex flex-wrap gap-1.5">
                <flux:badge size="sm" :color="$user->role->color()" icon="papi-crown">{{ $user->role->label() }}</flux:badge>
                <flux:badge size="sm" color="zinc" icon="papi-lock">{{ count($user->permissionList()) }} permission(s)</flux:badge>
            </div>
        </div>
    </div>

    <x-settings.section icon="papi-camera" title="Photo de profil" description="Affichée dans le menu et la liste du personnel.">
        <flux:input type="file" wire:model="avatar" label="Photo (PNG, JPG ou WebP — 2 Mo max)" accept="image/png,image/jpeg,image/webp" />
        @if ($user->avatar_path)
            <flux:button size="sm" variant="ghost" icon="papi-trash" wire:click="removeAvatar" wire:confirm="Supprimer votre photo ?">Supprimer la photo</flux:button>
        @endif
    </x-settings.section>

    <x-settings.section icon="papi-user" title="Poste" description="Votre fonction dans l'établissement.">
        <flux:input wire:model="job_title" label="Poste" placeholder="Ex. : Responsable de salle" />
    </x-settings.section>

    <x-settings.section icon="papi-home" title="Page d'accueil" description="Écran affiché après la connexion.">
        <flux:radio.group wire:model="home" variant="cards" class="grid gap-3 @lg:grid-cols-3" aria-label="Page d'accueil">
            <flux:radio value="auto" icon="papi-sparkles" label="Automatique" description="{{ $user->hasRole(Role::Manager) ? 'Tableau de bord' : 'Caisse' }} selon votre rôle." />
            <flux:radio value="pos" icon="papi-cutlery" label="Caisse" description="Prise de commande." />
            @if ($user->hasRole(Role::Manager))
                <flux:radio value="manager" icon="papi-pie" label="Tableau de bord" description="Chiffres du jour." />
            @endif
        </flux:radio.group>
    </x-settings.section>

    <x-settings.actions />
</form>
