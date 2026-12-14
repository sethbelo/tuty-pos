<!DOCTYPE html>
<html lang="fr">
<head>
    @include('partials.head', ['title' => 'Bienvenue'])
</head>
<body class="min-h-screen bg-ink font-sans text-white antialiased">
    <div class="relative flex min-h-screen flex-col items-center justify-center overflow-hidden px-6">
        <div class="absolute -right-32 -top-32 size-[32rem] rounded-full bg-brand-600/30 blur-3xl"></div>
        <div class="absolute -bottom-40 -left-24 size-[28rem] rounded-full bg-brand-500/20 blur-3xl"></div>
        <img src="{{ asset('images/tuty-pos-logo-blanc.svg') }}" alt="TUTY POS" class="relative h-16 w-auto sm:h-20">
        <p class="relative mt-6 max-w-xl text-center text-lg text-zinc-300">Point de vente pour restaurants, bars et commerces : commandes, encaissement, stock et statistiques.</p>
        <div class="relative mt-10 flex gap-3">
            <flux:button :href="route('login')" variant="primary">Se connecter</flux:button>
            <flux:button :href="route('register')" class="!bg-white/10 !text-white !border-white/20">Créer un établissement</flux:button>
        </div>
    </div>
    @fluxScripts
</body>
</html>
