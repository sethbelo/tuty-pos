@extends('print.layout')

@section('a4-meta')
    <div class="bold">{{ $payment->reference() }}</div>
@endsection

@section('content')
    @php $order = $payment->order; @endphp
    <table style="margin-top:2mm">
        <tr><td>Justificatif</td><td class="right bold">{{ $payment->reference() }}</td></tr>
        <tr><td>Date</td><td class="right">{{ $payment->created_at->format('d/m/Y H:i') }}</td></tr>
        <tr><td>Commande</td><td class="right">{{ $order->reference() }}</td></tr>
        <tr><td>{{ $order->table ? 'Table' : 'Type' }}</td><td class="right">{{ $order->table ? $order->table->room->name.' · '.$order->table->name : $order->type->label() }}</td></tr>
        <tr><td>Encaissé par</td><td class="right">{{ $payment->user->name }}</td></tr>
        <tr><td>Moyen de paiement</td><td class="right bold">{{ $payment->method->label() }}</td></tr>
        @if ($payment->reference)<tr><td>Référence</td><td class="right">{{ $payment->reference }}</td></tr>@endif
    </table>
    <hr class="sep">
    <table class="totals" style="{{ $format === 'a4' ? 'width:45%; margin-left:auto' : '' }}">
        <tr class="grand"><td>MONTANT RÉGLÉ</td><td class="right">{{ money($payment->amount) }}</td></tr>
        @if ($payment->tendered)
            <tr><td>Montant reçu</td><td class="right">{{ money($payment->tendered) }}</td></tr>
            <tr><td>Monnaie rendue</td><td class="right">{{ money($payment->change) }}</td></tr>
        @endif
        <tr><td>Total commande</td><td class="right">{{ money($order->total) }}</td></tr>
        <tr><td>Total payé à ce jour</td><td class="right">{{ money($order->amount_paid) }}</td></tr>
        <tr class="bold"><td>Reste à payer</td><td class="right">{{ money($order->balance()) }}</td></tr>
    </table>
@endsection
