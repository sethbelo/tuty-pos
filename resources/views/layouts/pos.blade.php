@php
    // Mise en page « caisse » : plein écran, sans menu latéral ni barre de l'application.
    // Aussi utilisée par l'écran de connexion par code PIN (sans utilisateur connecté).
    $user = auth()->user();
    $theme = $user?->preference('theme') ?? 'system';
    $fontSize = ['compact' => '15px', 'large' => '17px'][$user?->preference('density')] ?? null;
@endphp
<!DOCTYPE html>
<html lang="fr" data-accent="{{ $user?->preference('accent') ?? 'orange' }}" @if ($fontSize) style="font-size: {{ $fontSize }}" @endif>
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
    @if ($user && \App\Services\PushNotifier::enabled())
        {{-- Notifications push : clé publique VAPID, abonnement et service worker. --}}
        <meta name="tuty-vapid" content="{{ config('webpush.public_key') }}">
        <meta name="tuty-push-url" content="{{ route('service.push.store') }}">
        <meta name="tuty-sw-url" content="{{ asset('sw.js') }}">
        <meta name="tuty-sw-scope" content="{{ rtrim(parse_url(url('/'), PHP_URL_PATH) ?? '', '/') }}/">
    @endif
</head>
<body class="min-h-dvh bg-zinc-100 lg:h-dvh lg:overflow-hidden font-sans antialiased dark:bg-zinc-900">
    {{ $slot }}

    @persist('toast')
        <flux:toast />
    @endpersist

    @fluxScripts
</body>
</html>
