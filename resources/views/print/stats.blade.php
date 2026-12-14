@extends('print.layout')

@section('a4-meta')
    <div class="small">Du {{ $from->format('d/m/Y') }} au {{ $to->format('d/m/Y') }}</div>
@endsection

@section('content')
    @if ($format !== 'a4')<div class="center small">Du {{ $from->format('d/m/Y') }} au {{ $to->format('d/m/Y') }}</div>@endif
    @if ($format === 'a4')
        <div class="kpis">
            <div class="kpi"><div class="small muted">Chiffre d'affaires</div><div class="v">{{ money($summary['revenue']) }}</div></div>
            <div class="kpi"><div class="small muted">Commandes</div><div class="v">{{ $summary['orders'] }}</div></div>
            <div class="kpi"><div class="small muted">Panier moyen</div><div class="v">{{ money($summary['average']) }}</div></div>
            <div class="kpi"><div class="small muted">Encaissé</div><div class="v">{{ money($summary['collected']) }}</div></div>
        </div>
    @else
        <table class="totals">
            <tr class="grand"><td>CA</td><td class="right">{{ money($summary['revenue']) }}</td></tr>
            <tr><td>Commandes</td><td class="right">{{ $summary['orders'] }}</td></tr>
            <tr><td>Panier moyen</td><td class="right">{{ money($summary['average']) }}</td></tr>
            <tr><td>Encaissé</td><td class="right">{{ money($summary['collected']) }}</td></tr>
            <tr><td>Remises</td><td class="right">{{ money($summary['discount']) }}</td></tr>
        </table>
    @endif

    <hr class="sep">
    <div class="bold">Ventes trimestrielles {{ $to->year }}</div>
    <table>
        <thead><tr><th>Trimestre</th><th class="right">Commandes</th><th class="right">Chiffre d'affaires</th></tr></thead>
        <tbody>
            @foreach ($quarters as $q => $data)
                <tr><td>T{{ $q }}</td><td class="right">{{ $data['orders'] }}</td><td class="right">{{ money($data['revenue']) }}</td></tr>
            @endforeach
        </tbody>
    </table>

    <hr class="sep">
    <div class="bold">Moyens de paiement</div>
    <table>
        @forelse ($methods as $m)
            <tr><td>{{ $m['label'] }} ({{ $m['count'] }})</td><td class="right">{{ money($m['total']) }}</td></tr>
        @empty
            <tr><td>Aucun encaissement.</td></tr>
        @endforelse
    </table>

    <hr class="sep">
    <div class="bold">Meilleures ventes</div>
    <table>
        <thead><tr><th>Produit</th><th class="right">Qté</th><th class="right">CA</th></tr></thead>
        <tbody>
            @foreach ($top as $t)
                <tr><td>{{ $t->name }}</td><td class="right">{{ qty($t->qty) }}</td><td class="right">{{ money($t->revenue) }}</td></tr>
            @endforeach
        </tbody>
    </table>

    @if ($format === 'a4')
        <hr class="sep">
        <div class="bold">Ventes par membre du personnel</div>
        <table>
            <thead><tr><th>Nom</th><th class="right">Commandes</th><th class="right">CA</th></tr></thead>
            <tbody>
                @foreach ($cashiers as $c)
                    <tr><td>{{ $c->name }}</td><td class="right">{{ $c->c }}</td><td class="right">{{ money($c->revenue) }}</td></tr>
                @endforeach
            </tbody>
        </table>

        <hr class="sep">
        <div class="bold">Ventes journalières</div>
        <table>
            <thead><tr><th>Jour</th><th class="right">Commandes</th><th class="right">Chiffre d'affaires</th></tr></thead>
            <tbody>
                @foreach ($daily as $d)
                    @if ($d['orders'] > 0)
                        <tr><td>{{ \Carbon\Carbon::parse($d['date'])->translatedFormat('l d/m/Y') }}</td><td class="right">{{ $d['orders'] }}</td><td class="right">{{ money($d['revenue']) }}</td></tr>
                    @endif
                @endforeach
            </tbody>
        </table>
    @endif
@endsection
