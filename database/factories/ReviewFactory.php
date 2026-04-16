<?php

namespace Database\Factories;

use App\Models\Review;
use App\Models\User;
use App\Models\Listing;
use App\Models\Booking;
use Illuminate\Database\Eloquent\Factories\Factory;

class ReviewFactory extends Factory
{
    protected $model = Review::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory()->customer(),
            'listing_id' => Listing::factory(),
            'booking_id' => Booking::factory(),
            'rating' => fake()->numberBetween(3, 5),
            'comment' => fake()->paragraphs(2, true),
            'response' => fake()->optional(0.6)->paragraph(),
            'responded_at' => fake()->optional(0.6)->dateTimeBetween('-10 days', 'now'),
            'is_flagged' => false,
            'flag_reason' => null,
            'flagged_at' => null,
            'flagged_by' => null,
        ];
    }

    public function highRating(): static
    {
        return $this->state(fn (array $attributes) => [
            'rating' => fake()->numberBetween(4, 5),
            'comment' => fake()->paragraphs(3, true),
        ]);
    }

    public function lowRating(): static
    {
        return $this->state(fn (array $attributes) => [
            'rating' => fake()->numberBetween(1, 2),
            'comment' => fake()->paragraphs(2, true),
        ]);
    }

    public function flagged(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_flagged' => true,
            'flag_reason' => fake()->sentence(),
            'flagged_at' => now(),
            'flagged_by' => 1, // Admin user
        ]);
    }

    public function withResponse(): static
    {
        return $this->state(fn (array $attributes) => [
            'response' => fake()->paragraph(),
            'responded_at' => fake()->dateTimeBetween('-5 days', 'now'),
        ]);
    }
}
