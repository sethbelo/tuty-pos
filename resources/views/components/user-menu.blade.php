@props(['user'])
<flux:menu class="w-60">
    <div class="px-2 py-1.5">
        <div class="truncate text-sm font-semibold">{{ $user->name }}</div>
        <div class="truncate text-xs text-zinc-500">{{ $user->email }}</div>
        <flux:badge size="sm" :color="$user->role->color()" class="mt-1">{{ $user->role->label() }}</flux:badge>
    </div>
    <flux:menu.separator />
    <flux:menu.item :href="route('profile')" icon="papi-user" wire:navigate>Mon profil</flux:menu.item>
    <flux:menu.item x-on:click="$flux.dark = ! $flux.dark" icon="papi-color-theme">Mode clair / sombre</flux:menu.item>
    <flux:menu.separator />
    <form method="POST" action="{{ route('logout') }}" class="w-full">
        @csrf
        <flux:menu.item as="button" type="submit" icon="papi-logout" class="w-full">Se déconnecter</flux:menu.item>
    </form>
</flux:menu>
