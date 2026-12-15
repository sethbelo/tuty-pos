<?php

namespace App\Livewire\Service;

use App\Enums\Role;
use App\Models\Establishment;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Connexion du personnel de service (serveurs, serveuses, cuisine) avec un
 * code à 6 chiffres, sur une tablette ou un téléphone partagé de l'établissement.
 */
#[Layout('layouts.pos')]
#[Title('Connexion du personnel')]
class PinLogin extends Component
{
    /** Essais permis par minute et par appareil. */
    public const MAX_ATTEMPTS = 5;

    #[Locked]
    public int $establishmentId;

    public string $pin = '';

    public function mount(Establishment $establishment): void
    {
        $this->establishmentId = $establishment->id;
    }

    public function updatedPin(): void
    {
        $this->pin = substr(preg_replace('/\D/', '', $this->pin), 0, User::PIN_LENGTH);
        if (strlen($this->pin) === User::PIN_LENGTH) {
            $this->login();
        }
    }

    public function login()
    {
        $key = 'pin-login:'.$this->establishmentId.':'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            $this->pin = '';
            throw ValidationException::withMessages([
                'pin' => 'Trop d\'essais. Réessayez dans '.RateLimiter::availableIn($key).' secondes.',
            ]);
        }

        $this->validate(['pin' => ['required', 'digits:'.User::PIN_LENGTH]], [
            'pin.digits' => 'Le code comporte '.User::PIN_LENGTH.' chiffres.',
        ], ['pin' => 'code']);

        $user = User::where('establishment_id', $this->establishmentId)
            ->where('pin_hash', User::pinFingerprint($this->establishmentId, $this->pin))
            ->where('is_active', true)
            ->first();

        if (! $user || ! $user->role->canHavePin()) {
            RateLimiter::hit($key, 60);
            $this->pin = '';
            throw ValidationException::withMessages(['pin' => 'Code incorrect.']);
        }

        RateLimiter::clear($key);
        Auth::login($user);
        session()->regenerate();
        // L'appareil revient sur ce pavé numérique à la déconnexion.
        session(['service_device' => $this->establishmentId]);

        return $this->redirect(
            $user->role === Role::Kitchen ? route('service.kitchen') : route('service.waiter'),
            navigate: false,
        );
    }

    public function render()
    {
        return view('livewire.service.pin-login', [
            'establishment' => Establishment::findOrFail($this->establishmentId),
        ]);
    }
}
