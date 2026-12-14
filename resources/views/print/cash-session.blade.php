@extends('print.layout')

@section('a4-meta')
    <div class="bold">{{ $session->user->name }}</div>
@endsection

@section('content')
    <table style="margin-top:2mm">
        <tr><td>Caissier·ère</td><td class="right bold">{{ $session->user->name }}</td></tr>
        <tr><td>Ouverture</td><td class="right">{{ $session->opened_at->format('d/m/Y H:i') }}</td></tr>
        <tr><td>Clôture</td><td class="right">{{ $session->closed_at?->format('d/m/Y H:i') ?? 'EN COURS' }}</td></tr>
        <tr><td>Commandes encaissées</td><td class="right">{{ $ordersCount }}</td></tr>
        <tr><td>Nombre de paiements</td><td class="right">{{ $session->payments->count() }}</td></tr>
    </table>
    <hr class="sep">
    <div class="bold">Encaissements par moyen de paiement</div>
    <table class="totals">
        @foreach ($methods as $m)
            <tr><td>{{ $m->label() }}</td><td class="right">{{ money($totals[$m->value] ?? 0) }}</td></tr>
        @endforeach
        <tr class="grand"><td>TOTAL ENCAISSÉ</td><td class="right">{{ money(array_sum($totals)) }}</td></tr>
    </table>
    <hr class="sep">
    <div class="bold">Contrôle des espèces</div>
    <table class="totals">
        <tr><td>Fond de caisse</td><td class="right">{{ money($session->opening_float) }}</td></tr>
        <tr><td>+ Encaissements espèces</td><td class="right">{{ money($totals['cash'] ?? 0) }}</td></tr>
        <tr><td class="small muted">(monnaie rendue : {{ money($changeGiven) }})</td><td></td></tr>
        <tr class="bold"><td>= Espèces attendues</td><td class="right">{{ money($expected) }}</td></tr>
        @if ($session->closed_at)
            <tr><td>Espèces comptées</td><td class="right">{{ money($session->counted_cash) }}</td></tr>
            <tr class="grand"><td>ÉCART</td><td class="right">{{ (float) $session->difference > 0 ? '+' : '' }}{{ money($session->difference) }}</td></tr>
        @endif
    </table>
    @if ($session->notes)<p class="small">Observations : {!! nl2br(e($session->notes)) !!}</p>@endif

    @if ($format === 'a4' && $session->payments->isNotEmpty())
        <hr class="sep">
        <div class="bold">Détail des paiements</div>
        <table>
            <thead><tr><th>Heure</th><th>Commande</th><th>Moyen</th><th>Référence</th><th class="right">Montant</th></tr></thead>
            <tbody>
                @foreach ($session->payments as $p)
                    <tr><td>{{ $p->created_at->format('H:i') }}</td><td>{{ $p->order->reference() }}</td><td>{{ $p->method->label() }}</td><td>{{ $p->reference }}</td><td class="right">{{ money($p->amount) }}</td></tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <table style="margin-top:8mm" class="small">
        <tr><td class="center">Signature caissier·ère<br><br><br>________________</td><td class="center">Signature gérant<br><br><br>________________</td></tr>
    </table>
@endsection
