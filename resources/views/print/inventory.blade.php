@extends('print.layout')

@section('a4-meta')
    <div class="small">Au {{ now()->format('d/m/Y H:i') }}</div>
@endsection

@section('content')
    @if ($format === 'a4' && ! $sheet)
        <div class="kpis" style="grid-template-columns: repeat(3, 1fr)">
            <div class="kpi"><div class="small muted">Produits</div><div class="v">{{ $products->count() }}</div></div>
            <div class="kpi"><div class="small muted">Valeur au coût</div><div class="v">{{ money($costValue) }}</div></div>
            <div class="kpi"><div class="small muted">Valeur à la vente</div><div class="v">{{ money($retailValue) }}</div></div>
        </div>
    @endif
    <table class="{{ $format === 'a4' ? '' : 'small' }}">
        <thead>
            <tr>
                <th>Produit</th>
                @if ($format === 'a4')<th>Catégorie</th>@endif
                <th class="right">{{ $sheet ? 'Théorique' : 'Stock' }}</th>
                @if ($sheet)
                    <th class="right" style="width:25%">Compté</th>
                @elseif ($format === 'a4')
                    <th>Unité</th><th class="right">Seuil</th><th class="right">Coût unit.</th><th class="right">Valeur</th><th>Alerte</th>
                @endif
            </tr>
        </thead>
        <tbody>
            @foreach ($products as $p)
                <tr>
                    <td>{{ $p->name }}</td>
                    @if ($format === 'a4')<td>{{ $p->category?->name }}</td>@endif
                    <td class="right">{{ $p->track_stock ? qty($p->stock_quantity) : '—' }}</td>
                    @if ($sheet)
                        <td class="right">__________</td>
                    @elseif ($format === 'a4')
                        <td>{{ $p->unit }}</td>
                        <td class="right">{{ $p->track_stock ? qty($p->alert_threshold) : '—' }}</td>
                        <td class="right">{{ money($p->cost) }}</td>
                        <td class="right">{{ $p->track_stock ? money((float) $p->stock_quantity * (float) $p->cost) : '—' }}</td>
                        <td>{{ $p->isLowStock() ? '⚠ À commander' : '' }}</td>
                    @endif
                </tr>
            @endforeach
        </tbody>
    </table>
    @if ($sheet)
        <table style="margin-top:10mm" class="small"><tr><td>Compté par : ____________________</td><td class="right">Date : ____ / ____ / ________</td></tr></table>
    @elseif ($format !== 'a4')
        <hr class="sep">
        <table class="totals"><tr class="grand"><td>Valeur (coût)</td><td class="right">{{ money($costValue) }}</td></tr></table>
    @endif
@endsection
