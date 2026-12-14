<!DOCTYPE html>
<html lang="fr">
<head>
    @include('partials.head')
</head>
<body class="min-h-screen bg-zinc-50 font-sans antialiased dark:bg-zinc-900">
    <div class="flex min-h-screen">
        <div class="relative hidden w-1/2 overflow-hidden bg-ink lg:flex lg:flex-col lg:justify-between lg:p-12">
            <div class="absolute -right-24 -top-24 size-96 rounded-full bg-brand-600/30 blur-3xl"></div>
            <div class="absolute -bottom-32 -left-16 size-96 rounded-full bg-brand-500/20 blur-3xl"></div>
            <img src="{{ asset('images/tuty-pos-logo-blanc.svg') }}" alt="TUTY POS" class="relative h-12 w-auto self-start">
            <div class="relative space-y-4 text-white">
                <h1 class="text-4xl font-bold leading-tight">La caisse simple et rapide<br>pour votre établissement.</h1>
                <p class="max-w-md text-lg text-zinc-300">Commandes par table, encaissement multi-moyens, stock, clôtures de caisse et statistiques, au même endroit.</p>
            </div>
            <p class="relative text-sm text-zinc-500">© {{ date('Y') }} TUTY POS</p>
        </div>
        <div class="flex w-full flex-col items-center justify-center px-6 py-12 lg:w-1/2">
            <a href="/" class="mb-8 lg:hidden" wire:navigate>
                <x-app-logo class="h-10 w-auto text-ink dark:text-white" />
            </a>
            <div class="w-full max-w-sm">
                {{ $slot }}
            </div>
        </div>
    </div>
    @fluxScripts
</body>
</html>
