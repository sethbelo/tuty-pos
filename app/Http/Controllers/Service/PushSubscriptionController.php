<?php

namespace App\Http\Controllers\Service;

use App\Http\Controllers\Controller;
use App\Models\PushSubscription;
use App\Services\PushNotifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Active ou coupe les notifications push de cet appareil pour la personne connectée.
 */
class PushSubscriptionController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        abort_unless(PushNotifier::enabled(), 404);

        $data = $request->validate([
            'context' => ['required', Rule::in([PushSubscription::KITCHEN, PushSubscription::WAITER])],
            'endpoint' => ['required', 'string', 'max:2000', 'url:https', function ($attribute, $value, $fail) {
                if (! self::allowedHost((string) parse_url($value, PHP_URL_HOST))) {
                    $fail('Service de notification non reconnu.');
                }
            }],
            'keys.p256dh' => ['required', 'string', 'max:255'],
            'keys.auth' => ['required', 'string', 'max:255'],
            'contentEncoding' => ['nullable', Rule::in(['aes128gcm', 'aesgcm'])],
        ]);

        $user = $request->user();
        $allowed = $data['context'] === PushSubscription::KITCHEN ? $user->canUseKitchenScreen() : $user->canUseWaiterScreen();
        abort_unless($allowed, 403);

        $hash = PushSubscription::hashEndpoint($data['endpoint']);

        // Un même navigateur ne reçoit que les alertes de la dernière personne connectée.
        PushSubscription::updateOrCreate(['endpoint_hash' => $hash], [
            'establishment_id' => $user->establishment_id,
            'user_id' => $user->id,
            'context' => $data['context'],
            'endpoint' => $data['endpoint'],
            'public_key' => $data['keys']['p256dh'],
            'auth_token' => $data['keys']['auth'],
            'content_encoding' => $data['contentEncoding'] ?? 'aes128gcm',
            'user_agent' => Str::limit((string) $request->userAgent(), 250, ''),
        ]);

        $request->session()->put('push_endpoint_hash', $hash);

        return response()->json(['status' => 'on']);
    }

    public function destroy(Request $request): JsonResponse
    {
        $data = $request->validate(['endpoint' => ['required', 'string', 'max:2000']]);

        PushSubscription::where('endpoint_hash', PushSubscription::hashEndpoint($data['endpoint']))
            ->where('user_id', $request->user()->id)
            ->delete();
        $request->session()->forget('push_endpoint_hash');

        return response()->json(['status' => 'off']);
    }

    public static function allowedHost(string $host): bool
    {
        $host = strtolower($host);
        foreach (config('webpush.hosts', []) as $pattern) {
            if ($host === $pattern || (str_starts_with($pattern, '*.') && str_ends_with($host, substr($pattern, 1)))) {
                return true;
            }
        }

        return false;
    }
}
