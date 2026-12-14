@extends('print.layout')

@section('a4-meta')
    @include('print.partials.period')
@endsection

@section('content')
    @if ($format !== 'a4')<div class="center">@include('print.partials.period')</div>@endif
    <div class="bold" style="margin-top:2mm">Totaux par moyen de paiement</div>
    <table class="totals" style="{{ $format === 'a4' ? 'width:50%' : '' }}">
        @foreach ($byMethod as $m)
            <tr><td>{{ $m['label'] }} ({{ $m['count'] }})</td><td class="right">{{ money($m['total']) }}</td></tr>
        @endforeach
        <tr class="grand"><td>TOTAL ENCAISSÉ</td><td class="right">{{ money($total) }}</td></tr>
    </table>
    <hr class="sep">
    <table class="{{ $format === 'a4' ? '' : 'small' }}">
        <thead><tr><th>Date</th><th>Commande</th><th>Moyen</th>@if ($format === 'a4')<th>Référence</th><th>Encaissé par</th>@endif<th class="right">Montant</th></tr></thead>
        <tbody>
            @forelse ($payments as $p)
                <tr>
                    <td>{{ $p->created_at->format($format === 'a4' ? 'd/m/Y H:i' : 'd/m H:i') }}</td>
                    <td>{{ $format === 'a4' ? $p->order->reference() : $p->order->number }}</td>
                    <td>{{ $p->method->label() }}</td>
                    @if ($format === 'a4')<td>{{ $p->reference }}</td><td>{{ $p->user->name }}</td>@endif
                    <td class="right">{{ money($p->amount) }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="center">Aucun paiement.</td></tr>
            @endforelse
        </tbody>
    </table>
@endsection
