<?php

namespace App\Models;

use App\Models\Concerns\BelongsToEstablishment;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Room extends Model
{
    use BelongsToEstablishment, HasFactory;

    protected $fillable = ['establishment_id', 'name', 'description', 'color', 'position', 'is_active'];

    /** Couleurs proposées pour distinguer les zones. */
    public const COLORS = [
        'zinc' => 'Gris', 'orange' => 'Orange', 'amber' => 'Ambre', 'emerald' => 'Vert',
        'teal' => 'Sarcelle', 'sky' => 'Bleu', 'indigo' => 'Indigo', 'violet' => 'Violet', 'rose' => 'Rose',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function tables(): HasMany
    {
        return $this->hasMany(DiningTable::class)->orderBy('position')->orderBy('id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(ZoneAssignment::class)->orderBy('kind')->orderBy('id');
    }
}
