<?php

namespace App\Http\Controllers\Api;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Resources\EstablishmentResource;
use App\Http\Resources\UserResource;
use App\Models\Establishment;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Connexion de la caisse mobile : e-mail et mot de passe, ou code PIN de
 * l'établissement. Chaque appareil reçoit son propre jeton.
 */
class AuthController extends Controller
{
    private const MAX_ATTEMPTS = 5;

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
            'device_name' => ['required', 'string', 'max:100'],
        ]);

        $key = 'api-login:'.Str::lower($data['email']).'|'.$request->ip();
        $this->throttle($key, 'email');

        $user = User::where('email', $data['email'])->first();
        if (! $user || ! Hash::check($data['password'], $user->password)) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages(['email' => 'Identifiants incorrects.']);
        }
        RateLimiter::clear($key);

        return $this->issue($user, $data['device_name']);
    }

    public function pin(Request $request): JsonResponse
    {
        $data = $request->validate([
            'establishment' => ['required', 'string', 'max:100'],
            'pin' => ['required', 'digits:'.User::PIN_LENGTH],
            'device_name' => ['required', 'string', 'max:100'],
        ], ['pin.digits' => 'Le code comporte '.User::PIN_LENGTH.' chiffres.']);

        $establishment = Establishment::where('slug', $data['establishment'])->first();
        $key = 'api-pin:'.($establishment?->id ?? $data['establishment']).'|'.$request->ip();
        $this->throttle($key, 'pin');

        $user = $establishment ? User::where('establishment_id', $establishment->id)
            ->where('pin_hash', User::pinFingerprint($establishment->id, $data['pin']))
            ->first() : null;

        if (! $user || ! $user->role->canHavePin()) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages(['pin' => $establishment ? 'Code incorrect.' : 'Établissement introuvable.']);
        }
        RateLimiter::clear($key);

        return $this->issue($user, $data['device_name']);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->profile($request->user())]);
    }

    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()->currentAccessToken();
        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }

        return response()->json(['data' => ['status' => 'logged_out']]);
    }

    private function issue(User $user, string $device): JsonResponse
    {
        if (! $user->is_active || ! $user->establishment_id) {
            throw ValidationException::withMessages(['email' => 'Ce compte est désactivé.']);
        }
        if (! $user->hasRole(Role::Cashier)) {
            throw ValidationException::withMessages(['email' => 'La caisse mobile est réservée au personnel de caisse.']);
        }

        $token = $user->createToken(Str::limit($device, 100, ''), ['pos'])->plainTextToken;

        return response()->json(['data' => ['token' => $token] + $this->profile($user)]);
    }

    private function profile(User $user): array
    {
        $session = $user->openCashSession();

        return [
            'user' => new UserResource($user),
            'establishment' => new EstablishmentResource($user->establishment),
            'cash_session' => $session ? CashSessionController::present($session) : null,
        ];
    }

    private function throttle(string $key, string $field): void
    {
        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            throw ValidationException::withMessages([
                $field => 'Trop d\'essais. Réessayez dans '.RateLimiter::availableIn($key).' secondes.',
            ]);
        }
    }
}
