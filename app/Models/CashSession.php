<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Models\Concerns\BelongsToEstablishment;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CashSession extends Model
{
    use BelongsToEstablishment, HasFactory;

    protected $fillable = [
        'establishment_id', 'user_id', 'opening_float', 'expected_cash', 'counted_cash',
        'difference', 'notes', 'opened_at', 'closed_at',
    ];

    protected function casts(): array
    {
        return [
            'opening_float' => 'decimal:2',
            'expected_cash' => 'decimal:2',
            'counted_cash' => 'decimal:2',
            'difference' => 'decimal:2',
            'opened_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function isOpen(): bool
    {
        return $this->closed_at === null;
    }

    /** Espèces attendues dans le tiroir = fond de caisse + encaissements espèces. */
    public function computeExpectedCash(): float
    {
        return (float) $this->opening_float
            + (float) $this->payments()->where('method', PaymentMethod::Cash->value)->sum('amount');
    }

    /** @return array<string, float> total encaissé par moyen de paiement */
    public function totalsByMethod(): array
    {
        return $this->payments()
            ->selectRaw('method, SUM(amount) as total')
            ->groupBy('method')
            ->pluck('total', 'method')
            ->map(fn ($v) => (float) $v)
            ->all();
    }
}
