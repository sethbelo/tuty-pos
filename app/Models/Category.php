<?php

namespace App\Models;

use App\Models\Concerns\BelongsToEstablishment;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    use BelongsToEstablishment, HasFactory;

    protected $fillable = ['establishment_id', 'name', 'color', 'sends_to_kitchen', 'position'];

    protected function casts(): array
    {
        return ['sends_to_kitchen' => 'boolean'];
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
