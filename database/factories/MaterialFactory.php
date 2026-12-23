<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Material>
 */
class MaterialFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->words(3, true),
            'category' => fake()->randomElement(['flower', 'wrapping', 'ribbon', 'accessory', 'other']),
            'stock' => fake()->randomFloat(2, 10, 100),
            'unit' => fake()->randomElement(['tangkai', 'meter', 'lembar', 'unit']),
            'cost_price' => fake()->numberBetween(5000, 50000),
            'min_stock' => fake()->randomFloat(2, 5, 20),
        ];
    }
}
