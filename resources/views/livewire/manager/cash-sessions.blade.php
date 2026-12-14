<div class="space-y-6">
    <div>
        <flux:heading size="xl">Clôtures de caisse</flux:heading>
        <flux:text>Sessions de caisse ouvertes et clôturées, avec écarts de comptage.</flux:text>
    </div>

    <flux:table :paginate="$sessions">
        <flux:table.columns>
            <flux:table.column>Caissier·ère</flux:table.column>
            <flux:table.column>Ouverture</flux:table.column>
            <flux:table.column>Clôture</flux:table.column>
            <flux:table.column align="end">Encaissé</flux:table.column>
            <flux:table.column align="end">Espèces attendues</flux:table.column>
            <flux:table.column align="end">Comptées</flux:table.column>
            <flux:table.column align="end">Écart</flux:table.column>
            <flux:table.column></flux:table.column>
        </flux:table.columns>
        <flux:table.rows>
            @forelse ($sessions as $s)
                <flux:table.row :key="$s->id">
                    <flux:table.cell class="font-medium">{{ $s->user->name }}</flux:table.cell>
                    <flux:table.cell>{{ $s->opened_at->format('d/m/Y H:i') }}</flux:table.cell>
                    <flux:table.cell>
                        @if ($s->closed_at) {{ $s->closed_at->format('d/m/Y H:i') }} @else <flux:badge size="sm" color="green">Ouverte</flux:badge> @endif
                    </flux:table.cell>
                    <flux:table.cell align="end">{{ money($s->payments_sum_amount) }} <span class="text-xs text-zinc-500">({{ $s->payments_count }})</span></flux:table.cell>
                    <flux:table.cell align="end">{{ $s->closed_at ? money($s->expected_cash) : money($s->computeExpectedCash()) }}</flux:table.cell>
                    <flux:table.cell align="end">{{ $s->closed_at ? money($s->counted_cash) : '—' }}</flux:table.cell>
                    <flux:table.cell align="end">
                        @if ($s->closed_at)
                            <span @class(['font-semibold', 'text-red-600' => $s->difference < 0, 'text-amber-600' => $s->difference > 0, 'text-green-700' => (float) $s->difference == 0])>{{ money($s->difference) }}</span>
                        @else — @endif
                    </flux:table.cell>
                    <flux:table.cell align="end"><flux:button size="sm" variant="ghost" icon="printer" :href="route('print.cash-session', $s)" target="_blank">Rapport</flux:button></flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row><flux:table.cell colspan="8" class="py-10 text-center text-zinc-500">Aucune session.</flux:table.cell></flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>
</div>
