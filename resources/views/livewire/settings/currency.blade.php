@php
    use App\Support\Currencies;
    use App\Support\Money;
    $mainCode = $establishment->currency_code;
@endphp
<div class="space-y-8">
    {{-- Devise principale --}}
    <form wire:submit="saveCurrency" class="space-y-8">
        <x-settings.section icon="papi-piggy-bank" title="Devise principale" description="Devise dans laquelle sont fixés les prix, encaissées les ventes et édités les documents.">
            <fieldset @disabled(! $this->canEditCurrency()) class="space-y-5">
                <flux:select wire:model.live="currency_code" label="Devise">
                    @foreach ($currencies as $code => $label)
                        <flux:select.option :value="$code">{{ $label }}</flux:select.option>
                    @endforeach
                </flux:select>
                <div class="grid gap-5 @lg:grid-cols-3">
                    <flux:input wire:model.live.debounce.300ms="currency" label="Symbole affiché" placeholder="FC, $, €…" />
                    <flux:select wire:model.live="currency_decimals" label="Décimales">
                        <flux:select.option value="0">0 (ex. 1 500)</flux:select.option>
                        <flux:select.option value="2">2 (ex. 15,50)</flux:select.option>
                        <flux:select.option value="3">3 (ex. 1,250)</flux:select.option>
                    </flux:select>
                    <flux:input wire:model="tax_rate" type="number" step="0.01" min="0" max="100" label="Taxe incluse (%)" description="0 pour ne pas afficher de taxe." />
                </div>
                <flux:text size="sm">Aperçu : <strong class="text-zinc-800 dark:text-white">{{ number_format(12500, (int) $currency_decimals, ',', "\u{202F}") }} {{ $currency }}</strong></flux:text>
                @if ($hasSales && $currency_code !== $mainCode)
                    <flux:callout icon="papi-alert-triangle" color="amber" heading="Les montants existants ne sont pas convertis.">
                        <flux:callout.text>Les prix des articles et l'historique des ventes restent tels quels : seule l'unité affichée change.</flux:callout.text>
                    </flux:callout>
                @endif
            </fieldset>
        </x-settings.section>

        @if ($this->canEditCurrency())
            <x-settings.actions label="Enregistrer la devise" />
        @endif
    </form>

    {{-- Taux de change --}}
    <form wire:submit="saveRate" class="space-y-8">
        <x-settings.section icon="papi-trending" title="Taux de change" description="Fixez le cours du dollar (ou d'une autre devise) pour afficher les équivalents et encaisser en devise étrangère.">
            <fieldset @disabled(! $this->canEditRate()) class="space-y-5">
                <flux:select wire:model.live="secondary_currency" label="Devise secondaire" placeholder="Aucune">
                    <flux:select.option value="">Aucune devise secondaire</flux:select.option>
                    @foreach ($currencies as $code => $label)
                        @continue($code === $mainCode)
                        <flux:select.option :value="$code">{{ $label }}</flux:select.option>
                    @endforeach
                </flux:select>

                @if ($secondary_currency)
                    <flux:radio.group wire:model.live="exchange_rate_mode" label="Mode de mise à jour" variant="cards" class="grid gap-3 @lg:grid-cols-2">
                        <flux:radio value="manual" icon="papi-pen" label="Taux fixé à la main" description="Vous saisissez le cours ; il ne change que si vous le modifiez." />
                        <flux:radio value="auto" icon="papi-cloud" label="Taux du marché, chaque jour" description="Récupéré automatiquement à 7 h via l'API configurée dans « API & intégrations »." />
                    </flux:radio.group>

                    <div class="grid items-end gap-3 @lg:grid-cols-[minmax(0,1fr)_auto]">
                        <flux:field>
                            <flux:label>Cours : 1 {{ Currencies::symbol($secondary_currency) }} ({{ $secondary_currency }}) =</flux:label>
                            <flux:input.group>
                                <flux:input wire:model.live.debounce.400ms="exchange_rate" type="number" step="any" min="0" placeholder="ex. 2850" />
                                <flux:input.group.suffix>{{ $establishment->currency }} ({{ $mainCode }})</flux:input.group.suffix>
                            </flux:input.group>
                            <flux:error name="exchange_rate" />
                        </flux:field>
                        <flux:button icon="papi-cloud" wire:click="fetchMarketRate" wire:loading.attr="disabled" wire:target="fetchMarketRate">Taux du marché</flux:button>
                    </div>

                    @if ($marketRate)
                        <flux:callout icon="papi-info" color="sky">
                            <flux:callout.text>Taux du marché : 1 {{ $secondary_currency }} = {{ number_format($marketRate, 4, ',', "\u{202F}") }} {{ $mainCode }}. Ajustez-le si besoin (marge de change), puis enregistrez.</flux:callout.text>
                        </flux:callout>
                    @endif

                    @if ($rate)
                        <div class="grid gap-3 rounded-xl bg-zinc-50 p-4 @lg:grid-cols-[minmax(0,1fr)_auto_minmax(0,1fr)] sm:items-center dark:bg-zinc-800">
                            <flux:input.group>
                                <flux:input wire:model.live.debounce.300ms="simulate" type="number" step="any" min="0" aria-label="Montant à convertir" />
                                <flux:input.group.suffix>{{ $secondary_currency }}</flux:input.group.suffix>
                            </flux:input.group>
                            <flux:icon.papi-arrow-right class="mx-auto size-5 text-zinc-400 @max-lg:rotate-90" />
                            <div class="text-lg font-semibold text-zinc-900 dark:text-white">{{ number_format($amount * $rate, $establishment->currency_decimals, ',', "\u{202F}") }} {{ $establishment->currency }}</div>
                        </div>
                        <flux:text size="sm">Inversement : 10 000 {{ $establishment->currency }} ≈ {{ Money::formatIn(10000 / $rate, $secondary_currency) }}</flux:text>
                    @endif

                    <div class="space-y-3">
                        <flux:switch wire:model="show_secondary_currency" label="Afficher l'équivalent en {{ $secondary_currency }}" description="Sur l'écran de caisse et les reçus, à côté du total." />
                        <flux:switch wire:model="accept_secondary_payments" label="Accepter les paiements en {{ $secondary_currency }}" description="Le caissier saisit le montant reçu en {{ $secondary_currency }} ; il est converti au taux du jour." />
                    </div>
                @endif

                @if ($establishment->exchange_rate_updated_at && $establishment->hasSecondaryCurrency())
                    <flux:text size="sm">Taux en vigueur : 1 {{ $establishment->secondary_currency }} = {{ number_format((float) $establishment->exchange_rate, 2, ',', "\u{202F}") }} {{ $mainCode }} · mis à jour {{ $establishment->exchange_rate_updated_at->diffForHumans() }}</flux:text>
                @endif
            </fieldset>
        </x-settings.section>

        @if ($this->canEditRate())
            <x-settings.actions label="Enregistrer le taux" />
        @endif
    </form>

    @if ($history->isNotEmpty())
        <x-settings.section icon="papi-clock" title="Historique des taux" description="Les 10 derniers cours enregistrés.">
            <flux:table>
                <flux:table.columns>
                    <flux:table.column>Date</flux:table.column>
                    <flux:table.column>Cours</flux:table.column>
                    <flux:table.column>Source</flux:table.column>
                    <flux:table.column>Par</flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @foreach ($history as $h)
                        <flux:table.row :key="$h->id">
                            <flux:table.cell>{{ $h->created_at->format('d/m/Y H:i') }}</flux:table.cell>
                            <flux:table.cell class="font-medium">1 {{ $h->base }} = {{ number_format((float) $h->rate, 2, ',', "\u{202F}") }} {{ $h->quote }}</flux:table.cell>
                            <flux:table.cell><flux:badge size="sm" :color="$h->source === 'api' ? 'sky' : 'zinc'" :icon="$h->source === 'api' ? 'papi-cloud' : 'papi-pen'">{{ $h->source === 'api' ? 'Marché' : 'Manuel' }}</flux:badge></flux:table.cell>
                            <flux:table.cell>{{ $h->user?->name ?? 'Automatique' }}</flux:table.cell>
                        </flux:table.row>
                    @endforeach
                </flux:table.rows>
            </flux:table>
        </x-settings.section>
    @endif
</div>
