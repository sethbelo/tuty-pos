<?php

namespace App\Models;

use App\Enums\AssignmentKind;
use App\Models\Concerns\BelongsToEstablishment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Serveur, serveuse ou prestataire affecté à une zone. */
class ZoneAssignment extends Model
{
    use BelongsToEstablishment;

    protected $fillable = [
        'establishment_id', 'room_id', 'user_id', 'kind', 'name', 'company', 'phone', 'shift', 'note', 'is_active',
    ];

    protected function casts(): array
    {
        return ['kind' => AssignmentKind::class, 'is_active' => 'boolean'];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Nom affiché : celui du compte, sinon le nom saisi. */
    public function displayName(): string
    {
        return $this->user?->name ?? $this->name ?? '—';
    }
}
