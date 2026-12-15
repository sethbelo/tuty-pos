{{-- Recherche globale : Ctrl/⌘ + K ou « / » pour l'ouvrir, flèches + Entrée pour naviguer. --}}
<div
    class="relative w-full"
    x-data="{
        open: false,
        active: 0,
        links() { return [...this.$refs.panel?.querySelectorAll('a[data-result]') ?? []] },
        move(step) {
            const links = this.links();
            if (! links.length) return;
            this.active = (this.active + step + links.length) % links.length;
            links[this.active].scrollIntoView({ block: 'nearest' });
        },
        go() {
            const link = this.links()[this.active];
            if (link) { this.open = false; link.click(); }
        },
    }"
    x-on:keydown.window.prevent.cmd.k="$refs.input.focus(); open = true"
    x-on:keydown.window.prevent.ctrl.k="$refs.input.focus(); open = true"
    x-on:keydown.window.slash="if (! ['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement?.tagName) && ! document.activeElement?.isContentEditable) { $event.preventDefault(); $refs.input.focus(); open = true }"
    x-on:click.outside="open = false"
    x-on:focusin="open = true"
>
    <flux:input
        x-ref="input"
        wire:model.live.debounce.250ms="query"
        x-on:input="active = 0; open = true"
        x-on:keydown.down.prevent="move(1)"
        x-on:keydown.up.prevent="move(-1)"
        x-on:keydown.enter.prevent="go()"
        x-on:keydown.escape="open = false; $el.blur()"
        icon="papi-search"
        size="sm"
        kbd="⌘K"
        placeholder="Rechercher une page, un article, une commande…"
        aria-label="Recherche globale"
        autocomplete="off"
        role="combobox"
        aria-controls="global-search-results"
        x-bind:aria-expanded="open && $wire.query !== ''"
    />

    <div
        x-ref="panel"
        x-show="open && $wire.query.trim() !== ''"
        x-transition.opacity.duration.100ms
        x-cloak
        id="global-search-results"
        role="listbox"
        class="absolute inset-x-0 top-full z-50 mt-2 max-h-[70vh] min-w-72 overflow-y-auto rounded-xl border border-zinc-200 bg-white p-2 shadow-lg dark:border-zinc-700 dark:bg-zinc-800"
    >
        <div wire:loading.delay class="px-3 py-2 text-xs text-zinc-500">Recherche…</div>

        @forelse ($groups as $group)
            <div wire:key="search-group-{{ $group['group'] }}" @class(['mt-2' => ! $loop->first])>
                <div class="px-2 pb-1 text-[11px] font-semibold uppercase tracking-wide text-zinc-400">{{ $group['group'] }}</div>
                @foreach ($group['items'] as $item)
                    <a
                        href="{{ $item['url'] }}"
                        wire:navigate
                        data-result
                        role="option"
                        x-on:mouseenter="active = links().indexOf($el)"
                        x-bind:class="links().indexOf($el) === active ? 'bg-zinc-100 dark:bg-zinc-700' : ''"
                        x-on:click="open = false"
                        class="flex items-center gap-3 rounded-lg px-2 py-1.5 text-sm text-zinc-700 dark:text-zinc-200"
                    >
                        <span class="grid size-7 shrink-0 place-items-center rounded-md bg-zinc-100 text-zinc-500 dark:bg-zinc-900 dark:text-zinc-400">
                            <flux:icon :icon="$item['icon']" class="size-4" />
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate font-medium">{{ $item['label'] }}</span>
                            @if ($item['hint'])
                                <span class="block truncate text-xs text-zinc-500">{{ $item['hint'] }}</span>
                            @endif
                        </span>
                    </a>
                @endforeach
            </div>
        @empty
            <div wire:loading.remove class="px-3 py-6 text-center text-sm text-zinc-500">
                Aucun résultat pour « {{ $query }} ».
            </div>
        @endforelse
    </div>
</div>
