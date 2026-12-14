<div class="max-w-4xl space-y-6">
    <div>
        <flux:heading size="xl">Session de caisse</flux:heading>
        <flux:text>Ouvrez votre caisse avec un fond de caisse, puis clôturez-la en fin de service en comptant les espèces.</flux:text>
    </div>

    @if ($session = $this->session)
        <div class="grid gap-4 sm:grid-cols-3">
            <x-stat label="Ouverte à" :value="$session->opened_at->format('d/m/Y H:i')" icon="papi-clock" />
            <x-stat label="Fond de caisse" :value="money($session->opening_float)" icon="papi-piggy-bank" />
            <x-stat label="Espèces attendues" :value="money($expected)" icon="banknotes" accent />
        </div>

        <flux:card>
            <flux:heading>Encaissements de la session</flux:heading>
            <flux:text class="mb-4">{{ $ordersCount }} commande(s) encaissée(s).</flux:text>
            <div class="grid gap-3 sm:grid-cols-3">
                @foreach ($methods as $method)
                    <div class="flex items-center justify-between rounded-lg bg-zinc-50 px-3 py-2 dark:bg-zinc-700/50">
                        <span class="flex items-center gap-2 text-sm"><flux:icon :name="$method->icon()" variant="mini" />{{ $method->label() }}</span>
                        <span class="font-semibold">{{ money($totals[$method->value] ?? 0) }}</span>
                    </div>
                @endforeach
            </div>
        </flux:card>

        <flux:card>
            <form wire:submit="close" class="space-y-4">
                <flux:heading>Clôturer la caisse</flux:heading>
                <flux:input wire:model.live.debounce.300ms="countedCash" type="number" step="any" min="0" label="Espèces comptées dans le tiroir" />
                @if (is_numeric($countedCash))
                    @php $diff = (float) $countedCash - $expected; @endphp
                    <flux:callout :color="abs($diff) < 0.01 ? 'green' : ($diff > 0 ? 'amber' : 'red')" icon="papi-info">
                        Écart : <strong>{{ $diff > 0 ? '+' : '' }}{{ money($diff) }}</strong>
                        {{ abs($diff) < 0.01 ? '— la caisse est juste.' : ($diff > 0 ? '— excédent.' : '— manquant.') }}
                    </flux:callout>
                @endif
                <flux:textarea wire:model="notes" label="Observations" rows="2" />
                <flux:button type="submit" variant="primary" icon="papi-lock" wire:confirm="Confirmer la clôture de caisse ?">Clôturer et imprimer le rapport</flux:button>
            </form>
        </flux:card>
    @else
        <flux:card class="max-w-md">
            <form wire:submit="open" class="space-y-4">
                <flux:heading>Ouvrir la caisse</flux:heading>
                <flux:input wire:model="openingFloat" type="number" step="any" min="0" label="Fond de caisse (espèces au départ)" />
                <flux:button type="submit" variant="primary" icon="papi-unlock">Ouvrir la caisse</flux:button>
            </form>
        </flux:card>
    @endif

    @if ($this->history->isNotEmpty())
        <div>
            <flux:heading class="mb-2">Mes dernières clôtures</flux:heading>
            <flux:table>
                <flux:table.columns>
                    <flux:table.column>Clôturée le</flux:table.column>
                    <flux:table.column align="end">Attendu</flux:table.column>
                    <flux:table.column align="end">Compté</flux:table.column>
                    <flux:table.column align="end">Écart</flux:table.column>
                    <flux:table.column></flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @foreach ($this->history as $s)
                        <flux:table.row :key="$s->id">
                            <flux:table.cell>{{ $s->closed_at->format('d/m/Y H:i') }}</flux:table.cell>
                            <flux:table.cell align="end">{{ money($s->expected_cash) }}</flux:table.cell>
                            <flux:table.cell align="end">{{ money($s->counted_cash) }}</flux:table.cell>
                            <flux:table.cell align="end"><span @class(['text-red-600' => $s->difference < 0, 'text-green-700' => $s->difference >= 0])>{{ money($s->difference) }}</span></flux:table.cell>
                            <flux:table.cell align="end"><flux:button size="sm" variant="ghost" icon="printer" :href="route('print.cash-session', $s)" target="_blank">Rapport</flux:button></flux:table.cell>
                        </flux:table.row>
                    @endforeach
                </flux:table.rows>
            </flux:table>
        </div>
    @endif
</div>
