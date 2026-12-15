<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\TableShape;
use App\Models\Concerns\BelongsToEstablishment;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class DiningTable extends Model
{
    use BelongsToEstablishment, HasFactory;

    protected $fillable = ['establishment_id', 'room_id', 'name', 'seats', 'shape', 'position', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'seats' => 'integer', 'shape' => TableShape::class, 'position' => 'integer'];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function openOrder(): HasOne
    {
        return $this->hasOne(Order::class)->where('status', OrderStatus::Open->value)->latestOfMany();
    }
}
