<?php

namespace Database\Factories;

use App\Models\Room;
use Illuminate\Database\Eloquent\Factories\Factory;

class DiningTableFactory extends Factory
{
    public function definition(): array
    {
        return [
            'room_id' => Room::factory(),
            'establishment_id' => fn (array $a) => Room::withoutGlobalScopes()->find($a['room_id'])->establishment_id,
            'name' => 'T'.fake()->unique()->numberBetween(1, 999),
            'seats' => 4,
            'is_active' => true,
        ];
    }
}
