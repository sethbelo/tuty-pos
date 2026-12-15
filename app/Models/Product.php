<?php

namespace App\Models;

use App\Models\Concerns\BelongsToEstablishment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use BelongsToEstablishment, HasFactory;

    protected $fillable = [
        'establishment_id', 'category_id', 'name', 'sku', 'barcode', 'price', 'cost', 'unit',
        'track_stock', 'stock_quantity', 'alert_threshold', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'cost' => 'decimal:2',
            'stock_quantity' => 'decimal:3',
            'alert_threshold' => 'decimal:3',
            'track_stock' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function scopeLowStock(Builder $query): void
    {
        $query->where('track_stock', true)->whereColumn('stock_quantity', '<=', 'alert_threshold');
    }

    public function isLowStock(): bool
    {
        return $this->track_stock && (float) $this->stock_quantity <= (float) $this->alert_threshold;
    }
}
