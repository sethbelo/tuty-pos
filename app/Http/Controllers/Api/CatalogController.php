<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\Category;
use App\Models\DiningTable;
use App\Models\Product;
use App\Models\Room;
use App\Support\Money;
use App\Support\ScanCode;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Catalogue de la caisse et plan de salle. */
class CatalogController extends Controller
{
    public function catalog(): JsonResponse
    {
        return response()->json(['data' => [
            'categories' => Category::orderBy('position')->orderBy('name')->get()
                ->map(fn (Category $c) => [
                    'id' => $c->id,
                    'name' => $c->name,
                    'color' => $c->color,
                    'sends_to_kitchen' => (bool) $c->sends_to_kitchen,
                ])->values(),
            'products' => ProductResource::collection(Product::active()->with('category')->orderBy('name')->get()),
        ]]);
    }

    /** Code lu par la caméra ou une douchette : l'article correspondant. */
    public function scan(Request $request): JsonResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:500']]);
        $product = ScanCode::findProduct($data['code']);

        abort_unless($product, 404, 'Aucun article ne correspond au code « '.ScanCode::normalize($data['code']).' ».');

        return response()->json(['data' => new ProductResource($product->loadMissing('category'))]);
    }

    /** Zones, tables et commande en cours de chaque table. */
    public function floor(): JsonResponse
    {
        $rooms = Room::where('is_active', true)
            ->with(['tables' => fn ($q) => $q->where('is_active', true)->with('openOrder')->orderBy('position')->orderBy('name')])
            ->orderBy('position')->orderBy('id')->get();

        return response()->json(['data' => $rooms->map(fn (Room $room) => [
            'id' => $room->id,
            'name' => $room->name,
            'color' => $room->color,
            'tables' => $room->tables->map(fn (DiningTable $table) => [
                'id' => $table->id,
                'name' => $table->name,
                'seats' => $table->seats,
                'shape' => $table->shape?->value,
                'open_order' => $table->openOrder ? [
                    'id' => $table->openOrder->id,
                    'reference' => $table->openOrder->reference(),
                    'total' => (float) $table->openOrder->total,
                    'total_label' => Money::format($table->openOrder->total),
                    'guests' => $table->openOrder->guests,
                    'created_at' => $table->openOrder->created_at?->toIso8601String(),
                ] : null,
            ])->values(),
        ])->values()]);
    }
}
