<form wire:submit="save" class="space-y-8">
    <x-settings.section icon="papi-color-theme" title="Thème" description="Clair, sombre, ou selon le réglage de votre appareil.">
        <flux:radio.group wire:model.live="theme" variant="cards" class="grid gap-3 @lg:grid-cols-3" aria-label="Thème">
            <flux:radio value="light" icon="papi-sun" label="Clair" description="Fond blanc, idéal en journée." />
            <flux:radio value="dark" icon="papi-moon" label="Sombre" description="Repose les yeux le soir." />
            <flux:radio value="system" icon="papi-screen-sharing" label="Automatique" description="Suit votre appareil." />
        </flux:radio.group>
    </x-settings.section>

    <x-settings.section icon="papi-palette" title="Couleur de l'application" description="Couleur des boutons, des onglets actifs et des éléments mis en avant.">
        <fieldset>
            <legend class="sr-only">Couleur d'accent</legend>
            <div class="flex flex-wrap gap-3">
                @foreach ($accents as $key => [$label, $hex])
                    <label wire:key="accent-{{ $key }}" class="group relative cursor-pointer" title="{{ $label }}">
                        <input type="radio" wire:model.live="accent" value="{{ $key }}" class="peer sr-only">
                        <span class="flex size-11 items-center justify-center rounded-full ring-2 ring-transparent ring-offset-2 ring-offset-white transition peer-checked:ring-zinc-900 peer-focus-visible:ring-zinc-400 dark:ring-offset-zinc-800 dark:peer-checked:ring-white" style="background-color: {{ $hex }}">
                            @if ($accent === $key)<flux:icon.papi-check class="size-5 text-white" />@endif
                        </span>
                        <span class="mt-1 block text-center text-xs text-zinc-500">{{ $label }}</span>
                    </label>
                @endforeach
            </div>
        </fieldset>
        @php $hex = $accents[$accent][1] ?? '#ea580c'; @endphp
        <div class="flex flex-wrap items-center gap-3 rounded-xl bg-zinc-50 p-4 dark:bg-zinc-900">
            <span class="inline-flex h-9 items-center gap-2 rounded-lg px-4 text-sm font-medium text-white" style="background-color: {{ $hex }}"><flux:icon.papi-check class="size-4" /> Bouton principal</span>
            <span class="inline-flex h-9 items-center rounded-lg border px-4 text-sm font-medium" style="border-color: {{ $hex }}; color: {{ $hex }}">Lien</span>
            <span class="inline-flex size-9 items-center justify-center rounded-lg text-white" style="background-color: {{ $hex }}"><flux:icon.papi-gears class="size-5" /></span>
            <flux:text size="sm">Aperçu</flux:text>
        </div>
    </x-settings.section>

    <x-settings.section icon="papi-sidebar" title="Disposition de l'interface" description="Emplacement du menu principal.">
        <flux:radio.group wire:model.live="layout" variant="cards" class="grid gap-3 @lg:grid-cols-2" aria-label="Disposition">
            <flux:radio value="sidebar" icon="papi-sidebar" label="Menu latéral" description="Menu à gauche, toujours visible sur grand écran." />
            <flux:radio value="topbar" icon="papi-multiples-screens" label="Barre supérieure" description="Menu en haut, plus de place pour le contenu (caisse)." />
        </flux:radio.group>
    </x-settings.section>

    <x-settings.section icon="papi-font" title="Densité et taille du texte" description="Compacte pour voir plus d'articles en caisse, grande pour une meilleure lisibilité.">
        <flux:radio.group wire:model.live="density" variant="segmented" aria-label="Densité" class="max-w-md">
            <flux:radio value="compact" label="Compacte" />
            <flux:radio value="normal" label="Normale" />
            <flux:radio value="large" label="Grande" />
        </flux:radio.group>
    </x-settings.section>

    <x-settings.actions label="Appliquer" />
</form>
