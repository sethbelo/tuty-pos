@extends('print.layout')

@section('a4-meta')
    @include('print.partials.period')
@endsection

@section('content')
    @if ($format !== 'a4')<div class="center">@include('print.partials.period')</div>@endif
    <table class="{{ $format === 'a4' ? '' : 'small' }}">
        <thead><tr><th>Date</th><th>Produit</th><th>Type</th><th class="right">Qté</th><th class="right">Stock</th>@if ($format === 'a4')<th>Motif</th><th>Par</th>@endif</tr></thead>
        <tbody>
            @forelse ($movements as $m)
                <tr>
                    <td>{{ $m->created_at->format($format === 'a4' ? 'd/m/Y H:i' : 'd/m') }}</td>
                    <td>{{ $m->product?->name }}</td>
                    <td>{{ $m->type->label() }}</td>
                    <td class="right">{{ $m->quantity > 0 ? '+' : '' }}{{ qty($m->quantity) }}</td>
                    <td class="right">{{ qty($m->balance_after) }}</td>
                    @if ($format === 'a4')<td>{{ $m->reason }}</td><td>{{ $m->user?->name }}</td>@endif
                </tr>
            @empty
                <tr><td colspan="7" class="center">Aucun mouvement.</td></tr>
            @endforelse
        </tbody>
    </table>
@endsection
