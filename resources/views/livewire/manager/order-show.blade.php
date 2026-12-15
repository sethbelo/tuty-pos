<div class="max-w-5xl space-y-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <flux:link :href="route('manager.sales')" wire:navigate class="text-sm">← Ventes</flux:link>
            <flux:heading size="xl" class="mt-1">Commande {{ $order->reference() }}</flux:heading>
            <div class="mt-2 flex flex-wrap gap-2">
                <flux:badge :color="$order->status->color()">{{ $order->status->label() }}</flux:badge>
                <flux:badge :color="$order->payment_status->color()">{{ $order->payment_status->label() }}</flux:badge>
                <flux:badge color="zinc">{{ $order->table ? $order->table->room->name.' · '.$order->table->name : $order->type->label() }}</flux:badge>
            </div>
        </div>
        <div class="flex flex-wrap gap-2">
            <flux:dropdown>
                <flux:button icon="printer" icon:trailing="chevron-down">Imprimer</flux:button>
                <flux:menu>
                    <flux:menu.group heading="Reçu">
                        <flux:menu.item :href="route('print.receipt', ['order' => $order, 'format' => '58'])" target="_blank">Ticket 58 mm</flux:menu.item>
                        <flux:menu.item :href="route('print.receipt', ['order' => $order, 'format' => '80'])" target="_blank">Ticket 80 mm</flux:menu.item>
                        <flux:menu.item :href="route('print.receipt', ['order' => $order, 'format' => 'a4'])" target="_blank">Reçu A4</flux:menu.item>
                    </flux:menu.group>
                    @if ($order->status !== \App\Enums\OrderStatus::Cancelled)
                        <flux:menu.group heading="Documents commerciaux">
                            @if ($order->status === \App\Enums\OrderStatus::Closed)
                                <flux:menu.item icon="papi-paper" :href="route('print.invoice', $order)" target="_blank">Facture {{ $order->invoiceNumber() }}</flux:menu.item>
                            @endif
                            <flux:menu.item icon="papi-newspaper" :href="route('print.quote', $order)" target="_blank">Devis {{ $order->quoteNumber() }}</flux:menu.item>
                        </flux:menu.group>
                    @endif
                    <flux:menu.item :href="route('print.order', $order)" target="_blank">Bon de commande</flux:menu.item>
                </flux:menu>
            </flux:dropdown>
            @if ($order->balance() > 0 && $order->status !== \App\Enums\OrderStatus::Cancelled)
                <flux:modal.trigger name="pay"><flux:button variant="primary" icon="banknotes">Enregistrer un paiement</flux:button></flux:modal.trigger>
            @endif
            @if ($order->status !== \App\Enums\OrderStatus::Cancelled && $order->payments->isEmpty() && auth()->user()->can('pos.cancel'))
                <flux:modal.trigger name="cancel"><flux:button variant="danger" icon="papi-trash">Annuler</flux:button></flux:modal.trigger>
            @endif
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-4">
        <x-stat label="Total" :value="money($order->total)" accent />
        <x-stat label="Payé" :value="money($order->amount_paid)" />
        <x-stat label="Reste dû" :value="money($order->balance())" />
        <x-stat label="Prise par" :value="$order->user->name" :hint="$order->created_at->format('d/m/Y H:i')" />
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <flux:card>
            <flux:heading class="mb-3">Articles</flux:heading>
            <flux:table>
                <flux:table.columns>
                    <flux:table.column>Article</flux:table.column>
                    <flux:table.column align="end">Qté</flux:table.column>
                    <flux:table.column align="end">P.U.</flux:table.column>
                    <flux:table.column align="end">Total</flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @foreach ($order->items as $item)
                        <flux:table.row :key="$item->id">
                            <flux:table.cell>{{ $item->name }}</flux:table.cell>
                            <flux:table.cell align="end">{{ qty($item->quantity) }}</flux:table.cell>
                            <flux:table.cell align="end">{{ money($item->unit_price) }}</flux:table.cell>
                            <flux:table.cell align="end">{{ money($item->total) }}</flux:table.cell>
                        </flux:table.row>
                    @endforeach
                </flux:table.rows>
            </flux:table>
            <div class="mt-3 space-y-1 text-sm">
                <div class="flex justify-between"><span>Sous-total</span><span>{{ money($order->subtotal) }}</span></div>
                @if ((float) $order->discount > 0)<div class="flex justify-between text-red-600"><span>Remise</span><span>− {{ money($order->discount) }}</span></div>@endif
                @if ((float) $order->tax_amount > 0)<div class="flex justify-between text-zinc-500"><span>dont taxes</span><span>{{ money($order->tax_amount) }}</span></div>@endif
                <div class="flex justify-between text-base font-bold"><span>Total</span><span>{{ money($order->total) }}</span></div>
            </div>
            @if ($order->notes)
                <flux:callout class="mt-3" icon="papi-info">{!! nl2br(e($order->notes)) !!}</flux:callout>
            @endif
        </flux:card>

        <flux:card>
            <flux:heading class="mb-3">Paiements</flux:heading>
            <div class="space-y-2">
                @forelse ($order->payments as $payment)
                    <div class="flex items-center justify-between gap-3 rounded-lg border border-zinc-200 p-3 dark:border-zinc-700" wire:key="pay-{{ $payment->id }}">
                        <div class="flex items-center gap-3">
                            <flux:icon :name="$payment->method->icon()" class="text-zinc-400" />
                            <div>
                                <div class="text-sm font-semibold">{{ $payment->method->label() }} · {{ money($payment->amount) }}</div>
                                <div class="text-xs text-zinc-500">{{ $payment->created_at->format('d/m/Y H:i') }} · {{ $payment->user->name }}{{ $payment->reference ? ' · réf. '.$payment->reference : '' }}{{ (float) $payment->change > 0 ? ' · rendu '.money($payment->change) : '' }}</div>
                            </div>
                        </div>
                        <flux:button size="sm" variant="ghost" icon="printer" :href="route('print.payment', $payment)" target="_blank" aria-label="Imprimer le justificatif" />
                    </div>
                @empty
                    <flux:text>Aucun paiement enregistré.</flux:text>
                @endforelse
            </div>
        </flux:card>
    </div>

    <flux:modal name="pay" class="w-full max-w-md">
        <form wire:submit="pay" class="space-y-4">
            <flux:heading size="lg">Enregistrer un paiement</flux:heading>
            <flux:text>Reste dû : <strong>{{ money($order->balance()) }}</strong></flux:text>
            <flux:select wire:model.live="payMethod" label="Moyen de paiement">
                @foreach ($methods as $m)<flux:select.option :value="$m->value">{{ $m->label() }}</flux:select.option>@endforeach
            </flux:select>
            <flux:input wire:model="payAmount" type="number" step="any" min="0" :label="$payMethod === 'cash' ? 'Montant remis' : 'Montant'" />
            <flux:input wire:model="payReference" label="Référence" placeholder="Facultatif" />
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Annuler</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary">Valider</flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal name="cancel" class="w-full max-w-md">
        <form wire:submit="cancel" class="space-y-4">
            <flux:heading size="lg">Annuler la commande</flux:heading>
            <flux:text>Les articles d'une commande clôturée sont remis en stock.</flux:text>
            <flux:input wire:model="cancelReason" label="Motif" />
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Retour</flux:button></flux:modal.close>
                <flux:button type="submit" variant="danger">Confirmer l'annulation</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
