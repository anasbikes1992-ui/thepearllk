<?php

namespace Database\Factories;

use App\Models\Conversation;
use App\Models\User;
use App\Models\Listing;
use Illuminate\Database\Eloquent\Factories\Factory;

class ConversationFactory extends Factory
{
    protected $model = Conversation::class;

    public function definition(): array
    {
        return [
            'listing_id' => Listing::factory(),
            'sender_id' => User::factory()->customer(),
            'receiver_id' => User::factory()->provider(),
            'last_message_at' => now(),
            'is_archived' => false,
        ];
    }

    public function archived(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_archived' => true,
        ]);
    }

    public function recent(): static
    {
        return $this->state(fn (array $attributes) => [
            'last_message_at' => now()->subMinutes(fake()->numberBetween(1, 60)),
        ]);
    }
}
