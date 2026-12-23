<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Order>
 */
class OrderFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_number' => 'ORD-' . now()->format('Y') . '-' . fake()->unique()->numberBetween(1000, 9999),
            'customer_name' => fake()->name(),
            'customer_phone' => fake()->phoneNumber(),
            'delivery_date' => fake()->dateTimeBetween('now', '+7 days'),
            'greeting_card_text' => fake()->optional()->sentence(),
            'status' => fake()->randomElement(OrderStatus::cases()),
            'total_amount' => fake()->numberBetween(100000, 1000000),
            'created_by' => \App\Models\User::factory(),
        ];
    }
}
