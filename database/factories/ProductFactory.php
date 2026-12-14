<?php

namespace Database\Factories;

use App\Models\Establishment;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProductFactory extends Factory
{
    public function definition(): array
    {
        return [
            'establishment_id' => Establishment::factory(),
            'name' => ucfirst(fake()->unique()->words(2, true)),
            'price' => fake()->randomElement([1500, 3000, 5000, 12000]),
            'cost' => 1000,
            'unit' => 'unité',
            'track_stock' => true,
            'stock_quantity' => 50,
            'alert_threshold' => 5,
            'is_active' => true,
        ];
    }
}
