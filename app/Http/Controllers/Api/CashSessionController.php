<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CashSession;
use App\Services\OrderService;
use App\Support\Money;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Session de caisse de la personne connectée : ouverture, état, clôture. */
class CashSessionController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $session = $request->user()->openCashSession();

        return response()->json(['data' => $session ? self::present($session) : null]);
    }

    public function open(Request $request, OrderService $orders): JsonResponse
    {
        $data = $request->validate(['opening_float' => ['required', 'numeric', 'min:0', 'max:999999999']], [], ['opening_float' => 'fond de caisse']);
        $session = $orders->openCashSession($request->user(), (float) $data['opening_float']);

        return response()->json(['data' => self::present($session)], 201);
    }

    public function close(Request $request, OrderService $orders): JsonResponse
    {
        $data = $request->validate([
            'counted_cash' => ['required', 'numeric', 'min:0', 'max:999999999'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [], ['counted_cash' => 'espèces comptées']);

        $session = $request->user()->openCashSession();
        if (! $session) {
            throw ValidationException::withMessages(['counted_cash' => 'Aucune session de caisse ouverte.']);
        }

        $session = $orders->closeCashSession($session, (float) $data['counted_cash'], $data['notes'] ?? null);

        return response()->json(['data' => self::present($session)]);
    }

    public static function present(CashSession $session): array
    {
        $e = $session->establishment;
        $expected = $session->isOpen() ? round($session->computeExpectedCash(), 2) : (float) $session->expected_cash;

        return [
            'id' => $session->id,
            'is_open' => $session->isOpen(),
            'opened_at' => $session->opened_at?->toIso8601String(),
            'closed_at' => $session->closed_at?->toIso8601String(),
            'opening_float' => (float) $session->opening_float,
            'expected_cash' => $expected,
            'counted_cash' => $session->counted_cash !== null ? (float) $session->counted_cash : null,
            'difference' => $session->difference !== null ? (float) $session->difference : null,
            'labels' => [
                'opening_float' => Money::format($session->opening_float, $e),
                'expected_cash' => Money::format($expected, $e),
                'difference' => $session->difference !== null ? Money::format($session->difference, $e) : null,
            ],
            'totals_by_method' => (object) $session->totalsByMethod(),
        ];
    }
}
