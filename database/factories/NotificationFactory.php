<?php

namespace Database\Factories;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class NotificationFactory extends Factory
{
    protected $model = Notification::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'type' => fake()->randomElement([
                'booking_confirmed',
                'booking_cancelled',
                'new_message',
                'review_received',
                'payout_approved',
                'listing_approved',
            ]),
            'title' => fake()->sentence(4),
            'message' => fake()->sentence(),
            'data' => json_encode([
                'booking_id' => fake()->randomNumber(),
                'listing_id' => fake()->randomNumber(),
            ]),
            'is_read' => fake()->boolean(40),
            'read_at' => fake()->boolean(40) ? now() : null,
        ];
    }

    public function unread(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_read' => false,
            'read_at' => null,
        ]);
    }

    public function read(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_read' => true,
            'read_at' => now(),
        ]);
    }
}
