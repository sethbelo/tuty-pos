<?php

use App\Enums\Role;
use App\Models\Establishment;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    public string $establishment = '';
    public string $name = '';
    public string $email = '';
    public string $password = '';
    public string $password_confirmation = '';

    /**
     * Crée un nouvel établissement ; la personne inscrite en devient l'administrateur.
     */
    public function register(): void
    {
        $validated = $this->validate([
            'establishment' => ['required', 'string', 'max:255'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'string', 'confirmed', Rules\Password::defaults()],
        ]);

        $user = DB::transaction(function () use ($validated) {
            $establishment = Establishment::create([
                'name' => $validated['establishment'],
                'slug' => Str::slug($validated['establishment']).'-'.Str::lower(Str::random(5)),
                'receipt_footer' => 'Merci de votre visite !',
            ]);

            return User::create([
                'establishment_id' => $establishment->id,
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role' => Role::Admin,
            ]);
        });

        event(new Registered($user));

        Auth::login($user);

        $this->redirect(route('dashboard', absolute: false), navigate: true);
    }
}; ?>

<div>
    <flux:heading size="xl">Créer un établissement</flux:heading>
    <flux:text class="mt-1">Vous en serez l'administrateur et pourrez ajouter gérants et caissiers.</flux:text>

    <form wire:submit="register" class="mt-6 space-y-5">
        <flux:input wire:model="establishment" label="Nom de l'établissement" required autofocus placeholder="Restaurant Le Baobab" />
        <flux:input wire:model="name" label="Votre nom" required autocomplete="name" />
        <flux:input wire:model="email" label="Adresse e-mail" type="email" required autocomplete="username" />
        <flux:input wire:model="password" label="Mot de passe" type="password" required autocomplete="new-password" viewable />
        <flux:input wire:model="password_confirmation" label="Confirmer le mot de passe" type="password" required autocomplete="new-password" />

        <flux:button type="submit" variant="primary" class="w-full">Créer mon établissement</flux:button>
    </form>

    <flux:text class="mt-6 text-center text-sm">
        Déjà inscrit ? <flux:link :href="route('login')" wire:navigate>Se connecter</flux:link>
    </flux:text>
</div>
