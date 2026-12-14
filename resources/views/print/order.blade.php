@extends('print.layout')

@section('a4-meta')
    <div class="bold">{{ $order->reference() }}</div>
@endsection

@section('content')
    <div class="center" style="margin:2mm 0">
        <div class="big bold">{{ $order->table ? $order->table->room->name.' · '.$order->table->name : 'À EMPORTER' }}</div>
        <div>{{ $order->reference() }} · {{ now()->format('d/m/Y H:i') }}</div>
        <div class="small">Prise par {{ $order->user->name }}@if ($order->guests) · {{ $order->guests }} couvert(s)@endif</div>
    </div>
    <table>
        <thead><tr><th style="width:15%">Qté</th><th>Article</th></tr></thead>
        <tbody>
            @foreach ($order->items as $item)
                <tr>
                    <td class="big bold">{{ qty($item->quantity) }}</td>
                    <td class="big">{{ $item->name }}@if ($item->notes)<br><span class="small">→ {{ $item->notes }}</span>@endif</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    @if ($order->notes)<hr class="sep"><div class="small">Note : {!! nl2br(e($order->notes)) !!}</div>@endif
    <p class="center small">{{ $order->items->sum('quantity') + 0 }} article(s)</p>
@endsection
