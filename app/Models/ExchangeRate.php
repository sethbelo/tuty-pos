<?php

namespace App\Models;

use App\Models\Concerns\BelongsToEstablishment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Historique des taux de change : 1 {base} = {rate} {quote}. */
class ExchangeRate extends Model
{
    use BelongsToEstablishment;

    protected $fillable = ['establishment_id', 'user_id', 'base', 'quote', 'rate', 'source'];

    protected function casts(): array
    {
        return ['rate' => 'decimal:6'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
