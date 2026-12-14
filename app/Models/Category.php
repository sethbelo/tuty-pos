<?php

namespace App\Models;

use App\Models\Concerns\BelongsToEstablishment;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    use BelongsToEstablishment, HasFactory;

    protected $fillable = ['establishment_id', 'name', 'color', 'position'];

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
