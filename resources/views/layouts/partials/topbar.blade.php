{{--
    Barre du haut, commune aux deux dispositions :
    bouton du menu, (logo + menu en mode « barre du haut »), titre de la page, recherche,
    état de la caisse, établissement, thème et profil.
--}}
<flux:header sticky @class([
    'gap-2 border-b border-zinc-200 bg-white/90 backdrop-blur sm:gap-3 dark:border-zinc-700 dark:bg-zinc-900/90 print:hidden',
    '!px-3 sm:!px-4 lg:!px-6',
])>
    {{-- Ouvre / replie le menu latéral (sur grand écran : replié en icônes ; sur mobile : tiroir). --}}
    <flux:tooltip @class(['shrink-0', 'lg:hidden' => $topbar]) :content="$topbar ? 'Ouvrir le menu' : 'Replier / déplier le menu'" position="bottom">
        <flux:sidebar.toggle
            @class(['lg:hidden' => $topbar])
            icon="papi-sidebar"
            aria-label="{{ $topbar ? 'Ouvrir le menu' : 'Replier ou déplier le menu latéral' }}"
        />
    </flux:tooltip>

    @if ($topbar)
        <a href="{{ route('dashboard') }}" class="me-2 flex shrink-0 items-center text-ink dark:text-white" wire:navigate aria-label="Accueil TUTY POS">
            <x-app-logo class="h-6 w-auto max-sm:hidden" />
            <x-app-logo-icon class="size-7 sm:hidden" />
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
    @else
        <x-app-logo-icon class="size-7 shrink-0 lg:hidden" />
        @if ($currentPage)
            <div class="hidden min-w-0 shrink-0 items-center gap-2 text-sm md:flex">
                <flux:separator vertical class="my-2 max-lg:hidden" />
                <span class="text-zinc-400">{{ $currentPage['group'] }}</span>
                <flux:icon.papi-chevron-right class="size-3 text-zinc-400" />
                <span class="truncate font-medium text-zinc-800 dark:text-white">{{ $currentPage['label'] }}</span>
            </div>
        @endif
    @endif

    <div @class(['min-w-0 max-sm:flex-1', 'sm:flex-[0_1_28rem] lg:ms-4' => ! $topbar, 'sm:flex-[0_1_18rem] xl:flex-[0_1_22rem]' => $topbar])>
        <livewire:layout.global-search />
    </div>

    <flux:spacer class="max-sm:hidden" />

    {{-- État de la caisse de l'utilisateur. --}}
    <flux:tooltip class="shrink-0 max-xl:hidden" :content="$cashSession ? 'Caisse ouverte depuis '.$cashSession->opened_at->format('H:i') : 'Aucune caisse ouverte'" position="bottom">
        <a href="{{ route('pos.session') }}" wire:navigate
           @class([
               'hidden shrink-0 items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium xl:flex',
               'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300' => $cashSession,
               'bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300' => ! $cashSession,
           ])>
            <span @class(['size-1.5 rounded-full', 'bg-emerald-500' => $cashSession, 'bg-zinc-400' => ! $cashSession])></span>
            {{ $cashSession ? 'Caisse ouverte' : 'Caisse fermée' }}
        </a>
    </flux:tooltip>

    {{-- En mode menu latéral, l'établissement figure déjà dans le menu : badge réservé aux très grands écrans. --}}
    <flux:tooltip @class(['shrink-0', 'max-2xl:hidden' => ! $topbar, 'max-lg:hidden' => $topbar]) content="Établissement" position="bottom">
        <flux:badge size="sm" color="zinc" icon="papi-pillar" class="shrink-0 max-md:hidden">{{ $establishment?->name }}</flux:badge>
    </flux:tooltip>

    <livewire:layout.theme-switcher />

    <flux:dropdown position="bottom" align="end">
        <flux:profile :name="$user->name" :initials="$user->initials()" :avatar="$user->avatarUrl()" icon:trailing="chevron-down"
            class="shrink-0 max-xl:[&>span]:hidden" />
        <x-user-menu :user="$user" />
    </flux:dropdown>
</flux:header>
