@props(['title', 'push' => null])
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
    {{-- Alertes : notifications push (même application fermée) si possible, sinon alertes de l'écran ouvert. --}}
    <div
        x-data="{
            state: 'loading',
            busy: false,
            async init() {
                if (window.TutyPush?.supported()) {
                    this.state = await window.TutyPush.state(@js($push));
                } else {
                    const permission = window.TutyService?.permission() ?? 'unsupported';
                    this.state = permission === 'default' ? 'off' : 'unsupported';
                }
            },
            async toggle() {
                if (this.busy) return;
                this.busy = true;
                try {
                    this.state = this.state === 'on' ? await window.TutyPush.disable() : await window.TutyPush.enable(@js($push));
                    if (this.state === 'granted') this.state = 'unsupported';
                } finally {
                    this.busy = false;
                }
            },
        }"
        x-cloak
    >
        <template x-if="state === 'off'">
            <flux:button size="sm" icon="bell" x-on:click="toggle()" x-bind:disabled="busy">
                <span class="hidden sm:inline">Activer les notifications</span>
                <span class="sm:hidden">Alertes</span>
            </flux:button>
        </template>
        <template x-if="state === 'on'">
            <flux:tooltip content="Notifications activées sur cet appareil, même application fermée. Cliquer pour les couper." position="bottom">
                <flux:button size="sm" variant="subtle" icon="bell-alert" x-on:click="toggle()" x-bind:disabled="busy" aria-label="Couper les notifications" class="text-emerald-600! dark:text-emerald-400!" />
            </flux:tooltip>
        </template>
        <template x-if="state === 'denied'">
            <flux:tooltip content="Notifications bloquées : autorisez-les dans les réglages du navigateur pour ce site." position="bottom">
                <flux:button size="sm" variant="subtle" icon="bell-slash" aria-label="Notifications bloquées" class="text-red-500!" />
            </flux:tooltip>
        </template>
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
