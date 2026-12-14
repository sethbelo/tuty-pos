<?php

namespace Database\Factories;

use App\Models\Establishment;
use Illuminate\Database\Eloquent\Factories\Factory;

class RoomFactory extends Factory
{
    public function definition(): array
    {
        return ['establishment_id' => Establishment::factory(), 'name' => 'Salle '.fake()->unique()->numberBetween(1, 999), 'position' => 0];
    }
}
