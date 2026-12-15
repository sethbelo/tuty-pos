<?php

namespace App\Models;

use App\Enums\KitchenStatus;
use App\Models\Concerns\BelongsToEstablishment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Bon envoyé en cuisine : les articles « cuisine » d'une commande, à valider puis préparer. */
class KitchenTicket extends Model
{
    use BelongsToEstablishment;

    /** Minutes d'attente au-delà desquelles un bon passe en alerte (orange puis rouge). */
    public const WARN_AFTER = 10;

    public const LATE_AFTER = 20;

    protected $fillable = [
        'establishment_id', 'order_id', 'waiter_id', 'handled_by', 'number', 'status', 'note',
        'reject_reason', 'accepted_at', 'ready_at', 'served_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => KitchenStatus::class,
            'accepted_at' => 'datetime',
            'ready_at' => 'datetime',
            'served_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function waiter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'waiter_id');
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(KitchenTicketItem::class);
    }

    public function reference(): string
    {
        return 'BON-'.str_pad((string) $this->number, 4, '0', STR_PAD_LEFT);
    }

    /** Minutes écoulées depuis l'envoi (ou jusqu'à la fin de l'étape cuisine). */
    public function waitMinutes(): int
    {
        $end = $this->ready_at ?? ($this->status === KitchenStatus::Rejected ? $this->updated_at : null) ?? now();

        return (int) $this->created_at->diffInMinutes($end);
    }

    /**
     * Urgence selon l'attente : ok, warn ou late. Ne concerne que les bons
     * pas encore prêts.
     */
    public function urgency(): string
    {
        if (! in_array($this->status, [KitchenStatus::Pending, KitchenStatus::Preparing], true)) {
            return 'ok';
        }
        $minutes = $this->waitMinutes();

        return $minutes >= self::LATE_AFTER ? 'late' : ($minutes >= self::WARN_AFTER ? 'warn' : 'ok');
    }

    /** « Table T3 · Terrasse » ou « À emporter ». */
    public function destination(): string
    {
        // getRelationValue : depuis un modèle, ->table lirait la propriété protégée $table d'Eloquent.
        $table = $this->order?->getRelationValue('table');

        return $table ? 'Table '.$table->name.' · '.$table->room?->name : 'À emporter';
    }
}
