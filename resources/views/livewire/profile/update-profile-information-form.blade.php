<?php

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\Rule;
use Livewire\Volt\Component;

new class extends Component
{
    public string $name = '';
    public string $email = '';
    public ?string $phone = null;

    /**
     * Mount the component.
     */
    public function mount(): void
    {
        $this->name = Auth::user()->name;
        $this->email = Auth::user()->email;
        $this->phone = Auth::user()->phone;
    }

    /**
     * Update the profile information for the currently authenticated user.
     */
    public function updateProfileInformation(): void
    {
        $user = Auth::user();

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class)->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:40'],
        ], [], ['name' => 'nom', 'email' => 'e-mail', 'phone' => 'téléphone']);

        $user->fill($validated);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        $this->dispatch('profile-updated', name: $user->name);
        \Flux\Flux::toast('Informations personnelles enregistrées.', variant: 'success');
    }

    /**
     * Send an email verification notification to the current user.
     */
    public function sendVerification(): void
    {
        $user = Auth::user();

        if ($user->hasVerifiedEmail()) {
            $this->redirectIntended(default: route('dashboard', absolute: false));

            return;
        }

        $user->sendEmailVerificationNotification();

        Session::flash('status', 'verification-link-sent');
    }
}; ?>

<section class="space-y-6">
    <div>
        <flux:heading size="lg">Informations personnelles</flux:heading>
        <flux:text>Votre nom, votre adresse e-mail de connexion et votre téléphone.</flux:text>
    </div>

    <form wire:submit="updateProfileInformation" class="space-y-5">
        <flux:input wire:model="name" label="Nom complet" icon="papi-user" required autocomplete="name" />

        <div class="grid gap-5 @lg:grid-cols-2">
            <div class="space-y-2">
                <flux:input wire:model="email" type="email" label="E-mail (identifiant de connexion)" icon="papi-mail" required autocomplete="username" />

                @if (auth()->user() instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! auth()->user()->hasVerifiedEmail())
                    <flux:text size="sm">
                        Votre adresse e-mail n'est pas vérifiée.
                        <flux:link as="button" wire:click.prevent="sendVerification">Renvoyer le lien de vérification</flux:link>
                    </flux:text>
                    @if (session('status') === 'verification-link-sent')
                        <flux:text size="sm" class="text-green-600 dark:text-green-400">Un nouveau lien de vérification a été envoyé.</flux:text>
                    @endif
                @endif
            </div>
            <flux:input wire:model="phone" type="tel" label="Téléphone" icon="papi-phone" autocomplete="tel" />
        </div>

        <div class="flex items-center justify-end gap-4">
            <flux:button type="submit" variant="primary" icon="papi-check">Enregistrer</flux:button>
        </div>
    </form>
</section>
