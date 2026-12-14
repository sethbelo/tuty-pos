@extends('print.layout')

@section('a4-meta')
    <div class="bold">{{ $order->reference() }}</div>
    <div class="small">{{ $order->created_at->format('d/m/Y H:i') }}</div>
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
    @elseif ($order->isOpen() && $order->payment_status !== \App\Enums\PaymentStatus::Paid)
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
    </table>

    @if ($order->payments->isNotEmpty())
        <hr class="sep">
        <table class="small">
            @foreach ($order->payments as $p)
                <tr><td>{{ $p->method->label() }}@if ($p->reference) ({{ $p->reference }})@endif</td><td class="right">{{ money($p->amount) }}</td></tr>
                @if ($p->tendered && (float) $p->change > 0)
                    <tr><td class="muted">&nbsp;&nbsp;Reçu</td><td class="right muted">{{ money($p->tendered) }}</td></tr>
                    <tr><td class="muted">&nbsp;&nbsp;Rendu</td><td class="right muted">{{ money($p->change) }}</td></tr>
                @endif
            @endforeach
            <tr class="bold"><td>Total payé</td><td class="right">{{ money($order->amount_paid) }}</td></tr>
            @if ($order->balance() > 0)<tr class="bold"><td>RESTE À PAYER</td><td class="right">{{ money($order->balance()) }}</td></tr>@endif
        </table>
    @endif

    <p class="center bold" style="margin-top:2mm">{{ $order->payment_status === \App\Enums\PaymentStatus::Paid ? 'PAYÉ' : mb_strtoupper($order->payment_status->label()) }}</p>
@endsection
