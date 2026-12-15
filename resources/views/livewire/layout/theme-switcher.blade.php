{{-- Thème, couleur et disposition, modifiables sans quitter la page. --}}
<div
    class="relative"
    x-on:click.outside="open = false"
    x-on:keydown.escape.window="open = false"
    x-data="{
        open: false,
        theme: @js($theme),
        accent: @js($accent),
        setTheme(value) {
            this.theme = value;
            $flux.appearance = value;
            try { localStorage.setItem('tuty.theme', value) } catch {}
            $wire.setTheme(value);
        },
        setAccent(value) {
            this.accent = value;
            document.documentElement.dataset.accent = value;
            $wire.setAccent(value);
        },
    }"
>
    <flux:tooltip content="Thème et couleur" position="bottom">
        <flux:button variant="subtle" square size="sm" aria-label="Thème et couleur" aria-haspopup="dialog"
            x-on:click="open = ! open" x-bind:aria-expanded="open">
            <flux:icon.papi-color-theme class="size-5" />
        </flux:button>
    </flux:tooltip>

    {{-- Panneau maison (pas un menu Flux) : il reste ouvert pendant qu'on essaie les thèmes et couleurs. --}}
    <div
        x-show="open"
        x-transition.origin.top.right.duration.100ms
        x-cloak
        role="dialog"
        aria-label="Thème et couleur"
        class="absolute end-0 top-full z-50 mt-2 w-80 rounded-xl border border-zinc-200 bg-white p-1 shadow-lg dark:border-zinc-600 dark:bg-zinc-700"
    >
            <div class="space-y-4 p-2">                <div>
                    <div class="mb-2 text-xs font-semibold uppercase tracking-wide text-zinc-500">Thème</div>
                    <div class="grid grid-cols-3 gap-1 rounded-lg bg-zinc-100 p-1 dark:bg-zinc-800" role="radiogroup" aria-label="Thème">
                        @foreach (['light' => ['Clair', 'papi-sun'], 'dark' => ['Sombre', 'papi-moon'], 'system' => ['Auto', 'papi-multiples-screens']] as $value => [$label, $icon])
                            <button
                                type="button"
                                role="radio"
                                x-bind:aria-checked="theme === '{{ $value }}'"
                                x-on:click="setTheme('{{ $value }}')"
                                x-bind:class="theme === '{{ $value }}' ? 'bg-white text-zinc-900 shadow-sm dark:bg-zinc-600 dark:text-white' : 'text-zinc-500 hover:text-zinc-800 dark:hover:text-white'"
                                class="flex flex-col items-center gap-1 rounded-md px-2 py-1.5 text-xs font-medium"
                            >
                                <flux:icon :icon="$icon" class="size-4" />
                                {{ $label }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <div>
                    <div class="mb-2 text-xs font-semibold uppercase tracking-wide text-zinc-500">Couleur</div>
                    <div class="flex flex-wrap gap-1.5" role="radiogroup" aria-label="Couleur de l'application">
                        @foreach ($accents as $key => [$label, $hex])
                            <flux:tooltip :content="$label" position="bottom">
                                <button
                                    type="button"
                                    role="radio"
                                    aria-label="{{ $label }}"
                                    x-bind:aria-checked="accent === '{{ $key }}'"
                                    x-on:click="setAccent('{{ $key }}')"
                                    x-bind:class="accent === '{{ $key }}' ? 'ring-2 ring-offset-2 ring-zinc-900 dark:ring-white dark:ring-offset-zinc-700' : ''"
                                    class="grid size-6 place-items-center rounded-full"
                                    style="background-color: {{ $hex }}"
                                >
                                    <flux:icon.papi-check x-show="accent === '{{ $key }}'" class="size-3.5 text-white" />
                                </button>
                            </flux:tooltip>
                        @endforeach
                    </div>
                </div>

                <div>
                    <div class="mb-2 text-xs font-semibold uppercase tracking-wide text-zinc-500">Menu</div>
                    <div class="grid grid-cols-2 gap-1 rounded-lg bg-zinc-100 p-1 dark:bg-zinc-800">
                        @foreach (['sidebar' => ['Latéral', 'papi-sidebar'], 'topbar' => ['Barre du haut', 'papi-grid']] as $value => [$label, $icon])
                            <button
                                type="button"
                                wire:click="setLayout('{{ $value }}')"
                                @class([
                                    'flex items-center justify-center gap-1.5 rounded-md px-2 py-1.5 text-xs font-medium',
                                    'bg-white text-zinc-900 shadow-sm dark:bg-zinc-600 dark:text-white' => $layout === $value,
                                    'text-zinc-500 hover:text-zinc-800 dark:hover:text-white' => $layout !== $value,
                                ])
                                @if ($layout === $value) aria-pressed="true" @endif
                            >
                                <flux:icon :icon="$icon" class="size-4" />
                                {{ $label }}
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>

        <flux:separator class="my-1" />
        <a href="{{ route('settings', ['onglet' => 'apparence']) }}" wire:navigate x-on:click="open = false"
           class="flex items-center gap-2 rounded-md px-2 py-1.5 text-sm font-medium text-zinc-800 hover:bg-zinc-50 dark:text-white dark:hover:bg-zinc-600">
            <flux:icon.papi-palette class="size-4 text-zinc-400" />
            Plus d'options d'affichage
        </a>
    </div>
</div>
