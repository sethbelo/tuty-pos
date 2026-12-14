<?php

use App\Livewire\Forms\LoginForm;
use Illuminate\Support\Facades\Session;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    public LoginForm $form;

    public function login(): void
    {
        $this->validate();

        $this->form->authenticate();

        Session::regenerate();

        $this->redirectIntended(default: route('dashboard', absolute: false), navigate: true);
    }
}; ?>

<div>
    <flux:heading size="xl">Connexion</flux:heading>
    <flux:text class="mt-1">Accédez à votre caisse ou à votre espace de gestion.</flux:text>

    <x-auth-session-status class="mt-4" :status="session('status')" />

    <form wire:submit="login" class="mt-6 space-y-5">
        <flux:input wire:model="form.email" label="Adresse e-mail" type="email" required autofocus autocomplete="username" placeholder="vous@exemple.com" />

        <flux:input wire:model="form.password" label="Mot de passe" type="password" required autocomplete="current-password" viewable />

        <div class="flex items-center justify-between">
            <flux:checkbox wire:model="form.remember" label="Se souvenir de moi" />
            @if (Route::has('password.request'))
                <flux:link :href="route('password.request')" class="text-sm" wire:navigate>Mot de passe oublié ?</flux:link>
            @endif
        </div>

        <flux:button type="submit" variant="primary" class="w-full">Se connecter</flux:button>
    </form>

    <flux:text class="mt-6 text-center text-sm">
        Nouvel établissement ? <flux:link :href="route('register')" wire:navigate>Créer un compte</flux:link>
    </flux:text>

    @if (app()->environment('local'))
        <flux:callout icon="papi-info" class="mt-8" variant="secondary">
            <flux:callout.heading>Comptes de démonstration</flux:callout.heading>
            <flux:callout.text>
                admin@tuty.test · gerant@tuty.test · caisse@tuty.test<br>Mot de passe : <strong>password</strong>
            </flux:callout.text>
        </flux:callout>
    @endif
</div>
