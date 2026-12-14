@php
    use App\Enums\Role;
    $user = auth()->user();
    $establishment = $user->establishment;
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    @include('partials.head')
</head>
<body class="min-h-screen bg-white font-sans antialiased dark:bg-zinc-800">
    <flux:sidebar sticky collapsible="mobile" class="border-e border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900 print:hidden">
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
            <flux:sidebar.group heading="Caisse" class="grid">
                <flux:sidebar.item icon="papi-cutlery" :href="route('pos')" :current="request()->routeIs('pos')" wire:navigate>Prise de commande</flux:sidebar.item>
                <flux:sidebar.item icon="papi-tasks" :href="route('pos.orders')" :current="request()->routeIs('pos.orders')" wire:navigate>Commandes du jour</flux:sidebar.item>
                <flux:sidebar.item icon="papi-piggy-bank" :href="route('pos.session')" :current="request()->routeIs('pos.session')" wire:navigate>Session de caisse</flux:sidebar.item>
            </flux:sidebar.group>

            @if ($user->hasRole(Role::Manager))
                <flux:sidebar.group heading="Gestion" class="grid">
                    <flux:sidebar.item icon="papi-pie" :href="route('manager.dashboard')" :current="request()->routeIs('manager.dashboard')" wire:navigate>Tableau de bord</flux:sidebar.item>
                    <flux:sidebar.item icon="papi-list" :href="route('manager.sales')" :current="request()->routeIs('manager.sales', 'manager.orders.*')" wire:navigate>Ventes</flux:sidebar.item>
                    <flux:sidebar.item icon="papi-card" :href="route('manager.payments')" :current="request()->routeIs('manager.payments')" wire:navigate>Paiements</flux:sidebar.item>
                    <flux:sidebar.item icon="papi-archive" :href="route('manager.inventory')" :current="request()->routeIs('manager.inventory')" wire:navigate>Inventaire & stock</flux:sidebar.item>
                    <flux:sidebar.item icon="papi-arrow-right-down" :href="route('manager.movements')" :current="request()->routeIs('manager.movements')" wire:navigate>Mouvements de stock</flux:sidebar.item>
                    <flux:sidebar.item icon="papi-tag" :href="route('manager.categories')" :current="request()->routeIs('manager.categories')" wire:navigate>Catégories</flux:sidebar.item>
                    <flux:sidebar.item icon="papi-chair" :href="route('manager.floor')" :current="request()->routeIs('manager.floor')" wire:navigate>Salles & tables</flux:sidebar.item>
                    <flux:sidebar.item icon="papi-users" :href="route('manager.staff')" :current="request()->routeIs('manager.staff')" wire:navigate>Personnel</flux:sidebar.item>
                    <flux:sidebar.item icon="papi-lock" :href="route('manager.cash-sessions')" :current="request()->routeIs('manager.cash-sessions')" wire:navigate>Clôtures de caisse</flux:sidebar.item>
                    <flux:sidebar.item icon="papi-paper" :href="route('manager.reports')" :current="request()->routeIs('manager.reports')" wire:navigate>Rapports</flux:sidebar.item>
                </flux:sidebar.group>
            @endif

            @if ($user->isAdmin())
                <flux:sidebar.group heading="Administration" class="grid">
                    <flux:sidebar.item icon="papi-pillar" :href="route('admin.establishment')" :current="request()->routeIs('admin.*')" wire:navigate>Établissement & reçus</flux:sidebar.item>
                </flux:sidebar.group>
            @endif
        </flux:sidebar.nav>

        <flux:spacer />

        <flux:dropdown position="top" align="start" class="max-lg:hidden">
            <flux:sidebar.profile :name="$user->name" :initials="$user->initials()" icon:trailing="chevron-up-down" />
            <x-user-menu :user="$user" />
        </flux:dropdown>
    </flux:sidebar>

    <flux:header class="border-b border-zinc-200 bg-zinc-50 lg:hidden dark:border-zinc-700 dark:bg-zinc-900 print:hidden">
        <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />
        <x-app-logo class="ms-2 h-6 w-auto text-ink dark:text-white" />
        <flux:spacer />
        <flux:dropdown position="top" align="end">
            <flux:profile :initials="$user->initials()" icon-trailing="chevron-down" />
            <x-user-menu :user="$user" />
        </flux:dropdown>
    </flux:header>

    <flux:main>
        @isset($header)
            <div class="mb-6">{{ $header }}</div>
        @endisset
        {{ $slot }}
    </flux:main>

    @persist('toast')
        <flux:toast />
    @endpersist

    @fluxScripts
</body>
</html>
