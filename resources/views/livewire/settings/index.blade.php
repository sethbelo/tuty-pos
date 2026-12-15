<div class="space-y-6">
    <div class="flex items-center gap-4">
        <div class="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-[var(--color-accent)] text-[var(--color-accent-foreground)] shadow-sm">
            <flux:icon.papi-gears class="size-7" />
        </div>
        <div>
            <flux:heading size="xl">Paramètres</flux:heading>
            <flux:text>Établissement, devise, utilisateurs, apparence et compte personnel.</flux:text>
        </div>
    </div>

    <div class="grid gap-6 xl:grid-cols-[17rem_minmax(0,1fr)]">
        {{-- Onglets : liste verticale sur grand écran, défilement horizontal sur mobile --}}
        <nav aria-label="Rubriques des paramètres" class="min-w-0">
            <div role="tablist" aria-orientation="vertical" class="flex gap-2 overflow-x-auto pb-2 xl:sticky xl:top-6 xl:flex-col xl:gap-5 xl:overflow-visible xl:pb-0">
                @foreach ($groups as $group => $items)
                    <div class="flex shrink-0 gap-2 xl:flex-col xl:gap-1">
                        <div class="hidden px-3 pb-1 text-xs font-semibold uppercase tracking-wide text-zinc-400 xl:block dark:text-zinc-500">{{ $group }}</div>
                        @foreach ($items as $key => $item)
                            @php $active = $tab === $key; @endphp
                            <button
                                type="button"
                                role="tab"
                                id="tab-{{ $key }}"
                                aria-selected="{{ $active ? 'true' : 'false' }}"
                                aria-controls="panel-settings"
                                wire:click="select('{{ $key }}')"
                                wire:key="tab-{{ $key }}"
                                @class([
                                    'group flex shrink-0 items-center gap-3 rounded-xl border px-3 py-2 text-start transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--color-accent)] xl:w-full',
                                    'border-zinc-200 bg-white shadow-sm dark:border-zinc-600 dark:bg-zinc-700' => $active,
                                    'border-transparent hover:bg-zinc-100 dark:hover:bg-zinc-700/50' => ! $active,
                                ])
                            >
                                <span @class([
                                    'flex size-9 shrink-0 items-center justify-center rounded-lg transition',
                                    'bg-[var(--color-accent)] text-[var(--color-accent-foreground)]' => $active,
                                    'bg-zinc-100 text-zinc-500 group-hover:text-zinc-700 dark:bg-zinc-800 dark:text-zinc-400 dark:group-hover:text-zinc-200' => ! $active,
                                ])>
                                    <flux:icon :name="$item['icon']" class="size-5" />
                                </span>
                                <span class="min-w-0">
                                    <span @class(['block whitespace-nowrap text-sm font-medium xl:truncate xl:whitespace-normal', 'text-zinc-900 dark:text-white' => $active, 'text-zinc-600 dark:text-zinc-300' => ! $active])>{{ $item['label'] }}</span>
                                    <span class="hidden truncate text-xs text-zinc-500 xl:block dark:text-zinc-400">{{ $item['description'] }}</span>
                                </span>
                            </button>
                        @endforeach
                    </div>
                @endforeach
            </div>
        </nav>

        <section id="panel-settings" role="tabpanel" aria-labelledby="tab-{{ $tab }}" class="min-w-0">
            <flux:card class="@container p-5 sm:p-6">
                <div wire:loading.flex wire:target="select" class="items-center gap-2 py-10 text-sm text-zinc-500">
                    <flux:icon.loading class="size-5" /> Chargement…
                </div>
                <div wire:loading.remove wire:target="select">
                    @livewire($current['component'], key('settings-'.$tab))
                </div>
            </flux:card>
        </section>
    </div>
</div>
