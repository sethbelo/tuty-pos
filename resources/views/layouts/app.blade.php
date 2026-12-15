@php
    use App\Support\Navigation;
    $user = auth()->user();
    $establishment = $user->establishment;

    // Préférences d'affichage de l'utilisateur (Paramètres › Interface & thème).
    $theme = $user->preference('theme');
    $accent = $user->preference('accent');
    $topbar = $user->preference('layout') === 'topbar';
    $fontSize = ['compact' => '15px', 'large' => '17px'][$user->preference('density')] ?? null;

    // Menu principal, partagé entre le menu latéral, la barre supérieure et la recherche.
    $nav = Navigation::for($user);
    $currentPage = Navigation::current($user);
    $cashSession = $user->openCashSession();
@endphp
<!DOCTYPE html>
<html lang="fr" data-accent="{{ $accent }}" @if ($fontSize) style="font-size: {{ $fontSize }}" @endif>
<head>
    {{-- Applique le thème choisi dans les paramètres quand il change (un basculement manuel reste possible ensuite). --}}
    <script>
        (() => {
            const pref = @js($theme);
            try {
                if (localStorage.getItem('tuty.theme') !== pref) {
                    localStorage.setItem('tuty.theme', pref);
                    pref === 'system' ? localStorage.removeItem('flux.appearance') : localStorage.setItem('flux.appearance', pref);
                }
            } catch {}
        })();
    </script>
    @include('partials.head')
</head>
<body class="min-h-screen bg-white font-sans antialiased dark:bg-zinc-800">
    @if ($topbar)
        @include('layouts.partials.topbar', ['topbar' => true])
    @endif

    <flux:sidebar sticky :collapsible="$topbar ? 'mobile' : true" @class(['border-e border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900 print:hidden', 'lg:hidden' => $topbar])>
        <flux:sidebar.header>
            <a href="{{ route('dashboard') }}" class="flex items-center gap-2 text-ink dark:text-white" wire:navigate aria-label="Accueil TUTY POS">
                <x-app-logo class="h-7 w-auto in-data-flux-sidebar-collapsed-desktop:hidden" />
                <x-app-logo-icon class="hidden size-8 in-data-flux-sidebar-collapsed-desktop:block" />
            </a>
            <flux:sidebar.collapse class="lg:hidden" tooltip="Fermer le menu" />
        </flux:sidebar.header>

        <div class="rounded-lg border border-zinc-200 bg-white px-3 py-2 in-data-flux-sidebar-collapsed-desktop:hidden dark:border-zinc-700 dark:bg-zinc-800">
            <flux:text size="sm" class="text-xs uppercase tracking-wide">Établissement</flux:text>
            <div class="truncate text-sm font-semibold text-zinc-800 dark:text-white">{{ $establishment?->name }}</div>
        </div>

        <flux:sidebar.nav>
            {{-- Groupes faits à la main : les groupes Flux à titre disparaissent quand le menu est replié. --}}
            @foreach ($nav as $group => $items)
                <div class="grid" role="group" aria-label="{{ $group }}">
                    <div @class(['px-3 pb-1 text-sm font-medium leading-none text-zinc-400 in-data-flux-sidebar-collapsed-desktop:hidden', 'pt-2' => ! $loop->first])>{{ $group }}</div>
                    @unless ($loop->first)
                        <flux:separator class="my-2 hidden in-data-flux-sidebar-collapsed-desktop:block" />
                    @endunless
                    @foreach ($items as [$icon, $route, $label, $active])
                        <flux:sidebar.item :icon="$icon" :href="route($route)" :current="request()->routeIs(...$active)" wire:navigate>{{ $label }}</flux:sidebar.item>
                    @endforeach
                </div>
            @endforeach
        </flux:sidebar.nav>

        <flux:spacer />

        <div class="flex items-center gap-2 px-1 text-xs text-zinc-400 in-data-flux-sidebar-collapsed-desktop:hidden">
            <flux:icon.papi-info class="size-3.5" />
            <span>Ctrl + K pour rechercher</span>
        </div>
    </flux:sidebar>

    @unless ($topbar)
        @include('layouts.partials.topbar', ['topbar' => false])
    @endunless

    <flux:main :container="$topbar">
        @isset($header)
            <div class="mb-6">{{ $header }}</div>
        @endisset
        {{ $slot }}
    </flux:main>

    @persist('toast')
        <flux:toast />
    @endpersist

    @if (session('settings-toast'))
        <div x-data x-init="$nextTick(() => $flux.toast({ text: @js(session('settings-toast')), variant: 'success' }))"></div>
    @endif

    @fluxScripts
</body>
</html>
