<div class="space-y-6">
    <div>
        <flux:heading size="xl">Rapports imprimables</flux:heading>
        <flux:text>Choisissez la période et le format, puis ouvrez le rapport à imprimer. Reçus, bons de commande, justificatifs de paiement et clôtures sont imprimables depuis chaque écran.</flux:text>
    </div>

    <flux:card class="space-y-4">
        <div class="flex flex-wrap gap-2">
            <flux:button size="sm" wire:click="preset('today')">Aujourd'hui</flux:button>
            <flux:button size="sm" wire:click="preset('week')">Cette semaine</flux:button>
            <flux:button size="sm" wire:click="preset('month')">Ce mois</flux:button>
            <flux:button size="sm" wire:click="preset('quarter')">Ce trimestre</flux:button>
            <flux:button size="sm" wire:click="preset('year')">Cette année</flux:button>
        </div>
        <div class="grid gap-3 sm:grid-cols-3">
            <flux:input type="date" wire:model.live="from" label="Du" />
            <flux:input type="date" wire:model.live="to" label="Au" />
            <flux:select wire:model.live="format" label="Format">
                <flux:select.option value="a4">A4</flux:select.option>
                <flux:select.option value="80">Ticket 80 mm</flux:select.option>
                <flux:select.option value="58">Ticket 58 mm</flux:select.option>
            </flux:select>
        </div>
    </flux:card>

    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @foreach ($reports as $r)
            <a href="{{ $r['url'] }}" target="_blank" class="group flex gap-4 rounded-xl border border-zinc-200 bg-white p-5 transition hover:border-brand-400 hover:shadow-md dark:border-zinc-700 dark:bg-zinc-900">
                <div class="flex size-11 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-600 dark:bg-brand-900/40"><flux:icon :name="$r['icon']" /></div>
                <div>
                    <div class="font-semibold text-zinc-900 group-hover:text-brand-700 dark:text-white">{{ $r['title'] }}</div>
                    <div class="mt-1 text-sm text-zinc-500">{{ $r['text'] }}</div>
                </div>
            </a>
        @endforeach
    </div>
</div>
