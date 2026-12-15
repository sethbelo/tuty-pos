<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Abonnement Web Push d'un navigateur. Sur un appareil partagé, l'abonnement
 * suit la personne connectée : il est réattribué à chaque connexion.
 */
class PushSubscription extends Model
{
    public const KITCHEN = 'kitchen';

    public const WAITER = 'waiter';

    protected $fillable = [
        'establishment_id', 'user_id', 'context', 'endpoint', 'endpoint_hash',
        'public_key', 'auth_token', 'content_encoding', 'user_agent', 'last_used_at',
    ];

    protected $hidden = ['endpoint', 'public_key', 'auth_token'];

    protected function casts(): array
    {
        return [
            'last_used_at' => 'datetime',
        ];
    }

    public static function hashEndpoint(string $endpoint): string
    {
        return hash('sha256', $endpoint);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function establishment(): BelongsTo
    {
        return $this->belongsTo(Establishment::class);
    }
}
