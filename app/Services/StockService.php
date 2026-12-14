<?php

namespace App\Services;

use App\Enums\StockMovementType;
use App\Models\Order;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class StockService
{
    /**
     * Enregistre un mouvement de stock (quantité signée) et met à jour le stock du produit.
     */
    public function move(Product $product, StockMovementType $type, float $quantity, ?User $user = null, ?Order $order = null, ?string $reason = null): ?StockMovement
    {
        if (! $product->track_stock || $quantity == 0.0) {
            return null;
        }

        return DB::transaction(function () use ($product, $type, $quantity, $user, $order, $reason) {
            $fresh = Product::withoutGlobalScopes()->lockForUpdate()->findOrFail($product->id);
            $balance = round((float) $fresh->stock_quantity + $quantity, 3);
            $fresh->forceFill(['stock_quantity' => $balance])->save();
            $product->stock_quantity = $balance;

            return StockMovement::create([
                'establishment_id' => $fresh->establishment_id,
                'product_id' => $fresh->id,
                'user_id' => $user?->id,
                'order_id' => $order?->id,
                'type' => $type,
                'quantity' => $quantity,
                'balance_after' => $balance,
                'reason' => $reason,
            ]);
        });
    }

    /** Ajuste le stock à une quantité comptée (inventaire physique). */
    public function setCounted(Product $product, float $counted, ?User $user = null, ?string $reason = null): ?StockMovement
    {
        $delta = round($counted - (float) $product->stock_quantity, 3);

        return $this->move($product, StockMovementType::Adjustment, $delta, $user, null, $reason ?: 'Inventaire physique');
    }
}
