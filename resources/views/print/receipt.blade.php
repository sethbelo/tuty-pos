@extends('print.layout')
@php
    $document ??= 'receipt';
    $isQuote = $document === 'quote';
    $isInvoice = $document === 'invoice';
    $setting = fn ($key) => $establishment->invoiceSetting($key);
@endphp

@section('a4-meta')
    <div class="bold">{{ $isQuote ? 'Commande '.$order->reference() : $order->reference() }}</div>
    <div class="small">Date : {{ ($isInvoice ? ($order->closed_at ?? $order->created_at) : ($isQuote ? now() : $order->created_at))->format('d/m/Y') }}</div>
    @if ($isQuote)<div class="small bold">Valable jusqu'au {{ $validUntil->format('d/m/Y') }}</div>@endif
@endsection

@section('content')
    @if ($format !== 'a4')
        <table class="small">
            <tr><td>N°</td><td class="right bold">{{ $order->reference() }}</td></tr>
            <tr><td>Date</td><td class="right">{{ ($order->closed_at ?? $order->created_at)->format('d/m/Y H:i') }}</td></tr>
            <tr><td>{{ $order->table ? 'Table' : 'Type' }}</td><td class="right">{{ $order->table ? $order->table->room->name.' · '.$order->table->name : $order->type->label() }}</td></tr>
            <tr><td>Servi par</td><td class="right">{{ $order->user->name }}</td></tr>
        </table>
        <hr class="sep">
    @else
        <table class="small" style="margin-bottom:4mm">
            <tr>
                <td><strong>{{ $order->table ? 'Table' : 'Type' }} :</strong> {{ $order->table ? $order->table->room->name.' · '.$order->table->name : $order->type->label() }}</td>
                <td><strong>Servi par :</strong> {{ $order->user->name }}</td>
                <td class="right"><strong>Statut :</strong> {{ $order->status->label() }} · {{ $order->payment_status->label() }}</td>
            </tr>
            @if ($order->customer_name)<tr><td colspan="3"><strong>Client :</strong> {{ $order->customer_name }}</td></tr>@endif
        </table>
    @endif

    @if ($order->status === \App\Enums\OrderStatus::Cancelled)
        <div class="center bold big">*** COMMANDE ANNULÉE ***</div>
    @elseif (! $isQuote && $order->isOpen() && $order->payment_status !== \App\Enums\PaymentStatus::Paid)
        <div class="center bold">— NOTE / PRÉ-ADDITION —</div>
    @endif

    <table>
        <thead>
            <tr>
                <th>Article</th>
                <th class="right">Qté</th>
                @if ($format === 'a4')<th class="right">Prix unitaire</th>@endif
                <th class="right">Montant</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($order->items as $item)
                <tr>
                    <td>{{ $item->name }}@if ($format !== 'a4')<br><span class="small muted">{{ qty($item->quantity) }} × {{ money($item->unit_price) }}</span>@endif</td>
                    <td class="right">{{ qty($item->quantity) }}</td>
                    @if ($format === 'a4')<td class="right">{{ money($item->unit_price) }}</td>@endif
                    <td class="right">{{ money($item->total) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals" style="margin-top:2mm; {{ $format === 'a4' ? 'width:45%; margin-left:auto' : '' }}">
        <tr><td>Sous-total</td><td class="right">{{ money($order->subtotal) }}</td></tr>
        @if ((float) $order->discount > 0)<tr><td>Remise</td><td class="right">− {{ money($order->discount) }}</td></tr>@endif
        <tr class="grand"><td>TOTAL</td><td class="right">{{ money($order->total) }}</td></tr>
        @if ((float) $order->tax_amount > 0)<tr><td class="small">dont taxes ({{ rtrim(rtrim(number_format($establishment->tax_rate, 2, ',', ''), '0'), ',') }} %)</td><td class="right small">{{ money($order->tax_amount) }}</td></tr>@endif
        @if ($equivalent = money_secondary($order->total, $establishment))
            <tr><td class="small muted">Équivalent (1 {{ $establishment->secondarySymbol() }} = {{ number_format((float) $establishment->exchange_rate, 0, ',', "\u{202F}") }} {{ $establishment->currency }})</td><td class="right small muted">{{ $equivalent }}</td></tr>
        @endif
    </table>

    @if (! $isQuote && $order->payments->isNotEmpty())
        <hr class="sep">
        <table class="small">
            @foreach ($order->payments as $p)
                <tr><td>{{ $p->method->label() }}@if ($p->reference) ({{ $p->reference }})@endif @if ($p->foreign_amount)<span class="muted">— {{ \App\Support\Money::formatIn($p->foreign_amount, $p->currency) }} à {{ number_format((float) $p->exchange_rate, 0, ',', "\u{202F}") }}</span>@endif</td><td class="right">{{ money($p->amount) }}</td></tr>
                @if ($p->tendered && (float) $p->change > 0)
                    <tr><td class="muted">&nbsp;&nbsp;Reçu</td><td class="right muted">{{ money($p->tendered) }}</td></tr>
                    <tr><td class="muted">&nbsp;&nbsp;Rendu</td><td class="right muted">{{ money($p->change) }}</td></tr>
                @endif
            @endforeach
            <tr class="bold"><td>Total payé</td><td class="right">{{ money($order->amount_paid) }}</td></tr>
            @if ($order->balance() > 0)<tr class="bold"><td>RESTE À PAYER</td><td class="right">{{ money($order->balance()) }}</td></tr>@endif
        </table>
    @endif

    @if ($isQuote)
        <p class="small" style="margin-top:4mm">Devis valable jusqu'au <strong>{{ $validUntil->format('d/m/Y') }}</strong>. Prix exprimés en {{ $establishment->currency }}.</p>
        @if ($setting('quote_notes'))<p class="small">{!! nl2br(e($setting('quote_notes'))) !!}</p>@endif
    @else
        <p class="center bold" style="margin-top:2mm">{{ $order->payment_status === \App\Enums\PaymentStatus::Paid ? 'PAYÉ' : mb_strtoupper($order->payment_status->label()) }}</p>
    @endif

    @if ($isInvoice || $isQuote)
        @if ($isInvoice && $setting('payment_terms'))<p class="small"><strong>Conditions de paiement :</strong> {!! nl2br(e($setting('payment_terms'))) !!}</p>@endif
        @if ($setting('bank_details'))<p class="small"><strong>Coordonnées bancaires :</strong><br>{!! nl2br(e($setting('bank_details'))) !!}</p>@endif
        @if ($isInvoice && $setting('invoice_notes'))<p class="small">{!! nl2br(e($setting('invoice_notes'))) !!}</p>@endif
        @if ($setting('show_signature'))
            <table style="margin-top:8mm">
                <tr>
                    <td style="width:50%">@if ($isQuote)<div class="small bold">Bon pour accord (client)</div><div class="small muted">Date et signature</div>@endif</td>
                    <td style="width:50%; border:1px solid #999; height:28mm; vertical-align:top; padding:2mm"><div class="small bold">Signature et cachet</div><div class="small muted">{{ $establishment->name }}</div></td>
                </tr>
            </table>
        @endif
    @endif
@endsection
