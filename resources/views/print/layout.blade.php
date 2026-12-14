@php
    $fmtClass = 'fmt-'.$format;
    $pageSize = $format === 'a4' ? 'A4' : $format.'mm auto';
    $logo = $establishment->receipt_show_logo ? $establishment->logoDataUri() : null;
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · {{ $establishment->name }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @vite('resources/css/print.css')
    <style>@page { size: {{ $pageSize }}; margin: {{ $format === 'a4' ? '12mm' : '0' }}; }</style>
</head>
<body class="{{ $fmtClass }}">
    <nav class="toolbar">
        <span>Format :</span>
        @foreach (['58' => '58 mm', '80' => '80 mm', 'a4' => 'A4'] as $f => $label)
            <a href="{{ request()->fullUrlWithQuery(['format' => $f, 'auto' => null]) }}" class="{{ $format === (string) $f ? 'active' : '' }}">{{ $label }}</a>
        @endforeach
        <button type="button" class="primary" onclick="window.print()">Imprimer</button>
        <button type="button" onclick="window.close()">Fermer</button>
    </nav>

    <main class="sheet">
        @if ($format === 'a4')
            <header class="a4-header">
                <div>
                    @if ($logo)<img src="{{ $logo }}" alt="" class="logo">@endif
                    <div class="big bold">{{ $establishment->name }}</div>
                    @include('print.partials.identity')
                </div>
                <div class="right">
                    <div class="big bold">{{ $title }}</div>
                    @yield('a4-meta')
                    <div class="small muted">Édité le {{ now()->format('d/m/Y à H:i') }}<br>par {{ auth()->user()->name }}</div>
                </div>
            </header>
            @if ($establishment->receipt_header)<p class="small">{!! nl2br(e($establishment->receipt_header)) !!}</p>@endif
            <hr class="sep">
        @else
            <header class="center">
                @if ($logo)<img src="{{ $logo }}" alt="" class="logo">@endif
                <div class="big bold">{{ $establishment->name }}</div>
                @include('print.partials.identity')
                @if ($establishment->receipt_header)<div class="small">{!! nl2br(e($establishment->receipt_header)) !!}</div>@endif
            </header>
            <hr class="sep">
            <div class="center bold">{{ mb_strtoupper($title) }}</div>
        @endif

        @yield('content')

        <hr class="sep">
        <footer class="center small">
            @if ($establishment->receipt_footer)<div class="bold">{!! nl2br(e($establishment->receipt_footer)) !!}</div>@endif
            @if ($establishment->receipt_legal)<div class="muted" style="margin-top:1mm">{!! nl2br(e($establishment->receipt_legal)) !!}</div>@endif
            <div class="brandline">Édité avec TUTY POS · {{ now()->format('d/m/Y H:i') }}</div>
        </footer>
    </main>

    @if ($auto)
        <script>window.addEventListener('load', () => setTimeout(() => window.print(), 300));</script>
    @endif
</body>
</html>
