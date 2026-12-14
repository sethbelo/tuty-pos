@extends('print.layout')

@section('a4-meta')
    @include('print.partials.period')
@endsection

@section('content')
    @if ($format !== 'a4')<div class="center">@include('print.partials.period')</div>@endif
    @if ($format === 'a4')
        <div class="kpis">
            <div class="kpi"><div class="small muted">Commandes</div><div class="v">{{ $count }}</div></div>
            <div class="kpi"><div class="small muted">Montant total</div><div class="v">{{ money($total) }}</div></div>
            <div class="kpi"><div class="small muted">Encaissé</div><div class="v">{{ money($paid) }}</div></div>
            <div class="kpi"><div class="small muted">Reste dû</div><div class="v">{{ money($total - $paid) }}</div></div>
        </div>
        <table>
            <thead><tr><th>Commande</th><th>Date</th><th>Table / type</th><th>Personnel</th><th>Statut</th><th>Paiement</th><th class="right">Total</th><th class="right">Payé</th></tr></thead>
            <tbody>
                @forelse ($orders as $o)
                    <tr>
                        <td>{{ $o->reference() }}</td>
                        <td>{{ $o->created_at->format('d/m/Y H:i') }}</td>
                        <td>{{ $o->table ? $o->table->room->name.' · '.$o->table->name : $o->type->label() }}</td>
                        <td>{{ $o->user->name }}</td>
                        <td>{{ $o->status->label() }}</td>
                        <td>{{ $o->payment_status->label() }}</td>
                        <td class="right">{{ money($o->total) }}</td>
                        <td class="right">{{ money($o->amount_paid) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="center">Aucune commande.</td></tr>
                @endforelse
            </tbody>
        </table>
    @else
        <table class="small">
            <thead><tr><th>N°</th><th>État</th><th class="right">Total</th></tr></thead>
            <tbody>
                @foreach ($orders as $o)
                    <tr><td>{{ $o->number }} <span class="muted">{{ $o->created_at->format('d/m H:i') }}</span></td><td>{{ $o->status === \App\Enums\OrderStatus::Cancelled ? 'Annulée' : $o->payment_status->label() }}</td><td class="right">{{ money($o->total) }}</td></tr>
                @endforeach
            </tbody>
        </table>
        <hr class="sep">
        <table class="totals">
            <tr><td>Commandes</td><td class="right">{{ $count }}</td></tr>
            <tr><td>Annulées</td><td class="right">{{ $cancelled }}</td></tr>
            <tr class="grand"><td>TOTAL</td><td class="right">{{ money($total) }}</td></tr>
            <tr><td>Encaissé</td><td class="right">{{ money($paid) }}</td></tr>
            <tr><td>Reste dû</td><td class="right">{{ money($total - $paid) }}</td></tr>
        </table>
    @endif
@endsection
