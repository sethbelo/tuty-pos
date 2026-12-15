@php
    // Mise en page « caisse » : plein écran, sans menu latéral ni barre de l'application.
    $user = auth()->user();
    $theme = $user->preference('theme');
    $fontSize = ['compact' => '15px', 'large' => '17px'][$user->preference('density')] ?? null;
@endphp
<!DOCTYPE html>
<html lang="fr" data-accent="{{ $user->preference('accent') }}" @if ($fontSize) style="font-size: {{ $fontSize }}" @endif>
<head>
    <script>
        (() => {
            const pref = @js($theme);
            try {
                if (localStorage.getItem('tuty.theme') !== pref) {
                    localStorage.setItem('tuty.theme', pref);
                    pref === 'system' ? localStorage.removeItem('flux.appearance') : localStorage.setItem('flux.appearance', pref);
                }
            } catch {}
        })();
    </script>
    @include('partials.head')
</head>
<body class="min-h-dvh bg-zinc-100 lg:h-dvh lg:overflow-hidden font-sans antialiased dark:bg-zinc-900">
    {{ $slot }}

    @persist('toast')
        <flux:toast />
    @endpersist

    @fluxScripts
</body>
</html>
