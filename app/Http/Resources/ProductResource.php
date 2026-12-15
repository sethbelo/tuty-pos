<?php

namespace App\Http\Resources;

use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'category_id' => $this->category_id,
            'name' => $this->name,
            'sku' => $this->sku,
            'barcode' => $this->barcode,
            'unit' => $this->unit,
            'price' => (float) $this->price,
            'price_label' => Money::format($this->price),
            'track_stock' => (bool) $this->track_stock,
            'stock_quantity' => $this->track_stock ? (float) $this->stock_quantity : null,
            'low_stock' => $this->track_stock && $this->isLowStock(),
            'sends_to_kitchen' => (bool) $this->category?->sends_to_kitchen,
        ];
    }
}
