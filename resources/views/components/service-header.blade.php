@props(['title'])
{{-- En-tête des écrans de service : établissement, personne connectée, alertes et changement d'utilisateur. --}}
@php $user = auth()->user(); @endphp
<header class="sticky top-0 z-30 flex h-14 shrink-0 items-center gap-3 border-b border-zinc-200 bg-white/95 px-3 backdrop-blur dark:border-zinc-700 dark:bg-zinc-950/95 sm:px-4">
    <x-app-logo-icon class="size-8 shrink-0" />
    <div class="min-w-0 leading-tight">
        <div class="truncate text-sm font-semibold text-zinc-900 dark:text-white">{{ $title }}</div>
        <div class="truncate text-xs text-zinc-500">{{ $user->establishment->name }}</div>
    </div>
    <flux:spacer />
    {{ $slot }}
    <div
        x-data="{ state: window.TutyService?.permission() ?? 'unsupported' }"
        x-show="state === 'default'"
        x-cloak
    >
        <flux:button size="sm" icon="bell" x-on:click="state = await window.TutyService.ask()">Activer les alertes</flux:button>
    </div>
    <div class="flex items-center gap-2">
        <flux:avatar size="sm" circle :src="$user->avatarUrl()" :name="$user->name" />
        <div class="hidden leading-tight sm:block">
            <div class="text-sm font-medium text-zinc-900 dark:text-white">{{ $user->name }}</div>
            <div class="text-xs text-zinc-500">{{ $user->role->label() }}</div>
        </div>
    </div>
    @if (session('service_device'))
        <form method="POST" action="{{ route('service.leave') }}">
            @csrf
            <flux:tooltip content="Changer d'utilisateur" position="bottom">
                <flux:button type="submit" size="sm" variant="subtle" icon="papi-logout" aria-label="Changer d'utilisateur" />
            </flux:tooltip>
        </form>
    @else
        <flux:tooltip content="Retour à l'application" position="bottom">
            <flux:button size="sm" variant="subtle" icon="papi-cross" :href="route('dashboard')" aria-label="Retour à l'application" />
        </flux:tooltip>
    @endif
</header>
