<?php

namespace App\Models;

use App\Models\Concerns\BelongsToEstablishment;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Room extends Model
{
    use BelongsToEstablishment, HasFactory;

    protected $fillable = ['establishment_id', 'name', 'position'];

    public function tables(): HasMany
    {
        return $this->hasMany(DiningTable::class)->orderBy('name');
    }
}
