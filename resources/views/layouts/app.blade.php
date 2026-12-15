@php
    use App\Enums\Permission;
    use App\Enums\Role;
    $user = auth()->user();
    $establishment = $user->establishment;

    // Préférences d'affichage de l'utilisateur (Paramètres › Interface & thème).
    $theme = $user->preference('theme');
    $accent = $user->preference('accent');
    $topbar = $user->preference('layout') === 'topbar';
    $fontSize = ['compact' => '15px', 'large' => '17px'][$user->preference('density')] ?? null;

    // Menu principal, partagé entre le menu latéral et la barre supérieure.
    $nav = [
        'Caisse' => [
            ['papi-cutlery', 'pos', 'Prise de commande', ['pos']],
            ['papi-tasks', 'pos.orders', 'Commandes du jour', ['pos.orders']],
            ['papi-piggy-bank', 'pos.session', 'Session de caisse', ['pos.session']],
        ],
    ];
    if ($user->hasRole(Role::Manager)) {
        $nav['Gestion'] = array_values(array_filter([
            ['papi-pie', 'manager.dashboard', 'Tableau de bord', ['manager.dashboard']],
            ['papi-list', 'manager.sales', 'Ventes', ['manager.sales', 'manager.orders.*']],
            ['papi-card', 'manager.payments', 'Paiements', ['manager.payments']],
            ['papi-archive', 'manager.inventory', 'Inventaire & stock', ['manager.inventory']],
            ['papi-arrow-right-down', 'manager.movements', 'Mouvements de stock', ['manager.movements']],
            ['papi-tag', 'manager.categories', 'Catégories', ['manager.categories']],
            ['papi-chair', 'manager.floor', 'Salles & tables', ['manager.floor']],
            $user->hasPermission(Permission::StaffManage) ? ['papi-users', 'manager.staff', 'Personnel', ['manager.staff']] : null,
            ['papi-lock', 'manager.cash-sessions', 'Clôtures de caisse', ['manager.cash-sessions']],
            $user->hasPermission(Permission::ReportsView) ? ['papi-paper', 'manager.reports', 'Rapports', ['manager.reports']] : null,
        ]));
    }
    $nav['Réglages'] = [
        ['papi-gears', 'settings', 'Paramètres', ['settings']],
    ];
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
        <flux:header container class="border-b border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900 print:hidden">
            <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />
            <a href="{{ route('dashboard') }}" class="me-4 flex items-center text-ink dark:text-white" wire:navigate>
                <x-app-logo class="h-6 w-auto" />
            </a>
            <flux:navbar class="-mb-px max-lg:hidden">
                @foreach ($nav as $group => $items)
                    @if (count($items) === 1)
                        @php [$icon, $route, $label, $active] = $items[0]; @endphp
                        <flux:navbar.item :icon="$icon" :href="route($route)" :current="request()->routeIs(...$active)" wire:navigate>{{ $label }}</flux:navbar.item>
                    @else
                        <flux:dropdown>
                            <flux:navbar.item icon:trailing="chevron-down" :current="collect($items)->contains(fn ($i) => request()->routeIs(...$i[3]))">{{ $group }}</flux:navbar.item>
                            <flux:navmenu>
                                @foreach ($items as [$icon, $route, $label, $active])
                                    <flux:navmenu.item :icon="$icon" :href="route($route)" wire:navigate>{{ $label }}</flux:navmenu.item>
                                @endforeach
                            </flux:navmenu>
                        </flux:dropdown>
                    @endif
                @endforeach
            </flux:navbar>
            <flux:spacer />
            <flux:badge size="sm" color="zinc" class="me-3 max-sm:hidden">{{ $establishment?->name }}</flux:badge>
            <flux:dropdown position="top" align="end">
                <flux:profile :initials="$user->initials()" :avatar="$user->avatarUrl()" icon-trailing="chevron-down" />
                <x-user-menu :user="$user" />
            </flux:dropdown>
        </flux:header>
    @endif

    <flux:sidebar sticky collapsible="mobile" @class(['border-e border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900 print:hidden', 'lg:hidden' => $topbar])>
        <flux:sidebar.header>
            <a href="{{ route('dashboard') }}" class="flex items-center gap-2 text-ink dark:text-white" wire:navigate>
                <x-app-logo class="h-7 w-auto" />
            </a>
            <flux:sidebar.collapse class="lg:hidden" />
        </flux:sidebar.header>

        <div class="rounded-lg border border-zinc-200 bg-white px-3 py-2 dark:border-zinc-700 dark:bg-zinc-800">
            <flux:text size="sm" class="text-xs uppercase tracking-wide">Établissement</flux:text>
            <div class="truncate text-sm font-semibold text-zinc-800 dark:text-white">{{ $establishment?->name }}</div>
        </div>

        <flux:sidebar.nav>
            @foreach ($nav as $group => $items)
                <flux:sidebar.group :heading="$group" class="grid">
                    @foreach ($items as [$icon, $route, $label, $active])
                        <flux:sidebar.item :icon="$icon" :href="route($route)" :current="request()->routeIs(...$active)" wire:navigate>{{ $label }}</flux:sidebar.item>
                    @endforeach
                </flux:sidebar.group>
            @endforeach
        </flux:sidebar.nav>

        <flux:spacer />

        <flux:dropdown position="top" align="start" class="max-lg:hidden">
            <flux:sidebar.profile :name="$user->name" :initials="$user->initials()" :avatar="$user->avatarUrl()" icon:trailing="chevron-up-down" />
            <x-user-menu :user="$user" />
        </flux:dropdown>
    </flux:sidebar>

    @unless ($topbar)
        <flux:header class="border-b border-zinc-200 bg-zinc-50 lg:hidden dark:border-zinc-700 dark:bg-zinc-900 print:hidden">
            <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />
            <x-app-logo class="ms-2 h-6 w-auto text-ink dark:text-white" />
            <flux:spacer />
            <flux:dropdown position="top" align="end">
                <flux:profile :initials="$user->initials()" :avatar="$user->avatarUrl()" icon-trailing="chevron-down" />
                <x-user-menu :user="$user" />
            </flux:dropdown>
        </flux:header>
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
