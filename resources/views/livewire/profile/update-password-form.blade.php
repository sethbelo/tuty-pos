<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Livewire\Volt\Component;

new class extends Component
{
    public string $current_password = '';
    public string $password = '';
    public string $password_confirmation = '';

    /**
     * Update the password for the currently authenticated user.
     */
    public function updatePassword(): void
    {
        try {
            $validated = $this->validate([
                'current_password' => ['required', 'string', 'current_password'],
                'password' => ['required', 'string', Password::defaults(), 'confirmed'],
            ], [], ['current_password' => 'mot de passe actuel', 'password' => 'nouveau mot de passe']);
        } catch (ValidationException $e) {
            $this->reset('current_password', 'password', 'password_confirmation');

            throw $e;
        }

        Auth::user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        $this->reset('current_password', 'password', 'password_confirmation');

        $this->dispatch('password-updated');
        \Flux\Flux::toast('Mot de passe modifié.', variant: 'success');
    }
}; ?>

<section class="space-y-6">
    <div>
        <flux:heading size="lg">Mot de passe</flux:heading>
        <flux:text>Utilisez un mot de passe long et unique (8 caractères minimum).</flux:text>
    </div>

    <form wire:submit="updatePassword" class="space-y-5">
        <flux:input wire:model="current_password" type="password" label="Mot de passe actuel" icon="papi-lock" autocomplete="current-password" viewable />
        <div class="grid gap-5 @lg:grid-cols-2">
            <flux:input wire:model="password" type="password" label="Nouveau mot de passe" icon="papi-password" autocomplete="new-password" viewable />
            <flux:input wire:model="password_confirmation" type="password" label="Confirmer le nouveau mot de passe" icon="papi-password" autocomplete="new-password" viewable />
        </div>
        <div class="flex items-center justify-end gap-4">
            <flux:button type="submit" variant="primary" icon="papi-check">Modifier le mot de passe</flux:button>
        </div>
    </form>
</section>
