<?php

namespace Database\Factories;

use App\Models\Listing;
use App\Models\User;
use App\Models\Vertical;
use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class ListingFactory extends Factory
{
    protected $model = Listing::class;

    public function definition(): array
    {
        $title = fake()->sentence(4);
        $price = fake()->randomFloat(2, 20, 500);

        return [
            'user_id' => User::factory()->provider(),
            'vertical_id' => Vertical::factory(),
            'category_id' => Category::factory(),
            'title' => rtrim($title, '.'),
            'slug' => Str::slug($title) . '-' . Str::random(6),
            'description' => fake()->paragraphs(3, true),
            'price' => $price,
            'currency' => 'USD',
            'price_unit' => fake()->randomElement(['hour', 'day', 'session', 'night']),
            'location' => fake()->address(),
            'latitude' => fake()->latitude(24, 26),
            'longitude' => fake()->longitude(54, 56),
            'city' => fake()->city(),
            'state' => fake()->state(),
            'country' => 'UAE',
            'postal_code' => fake()->postcode(),
            'status' => 'active',
            'is_featured' => fake()->boolean(20),
            'is_verified' => fake()->boolean(80),
            'min_booking_hours' => fake()->numberBetween(1, 4),
            'max_booking_hours' => fake()->numberBetween(8, 24),
            'cancellation_policy' => fake()->randomElement(['flexible', 'moderate', 'strict']),
            'instant_booking' => fake()->boolean(60),
            'views_count' => fake()->numberBetween(0, 1000),
            'bookings_count' => fake()->numberBetween(0, 50),
            'rating' => fake()->randomFloat(2, 3.5, 5.0),
            'reviews_count' => fake()->numberBetween(0, 30),
        ];
    }

    public function active(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'active',
            'is_verified' => true,
        ]);
    }

    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'pending',
            'is_verified' => false,
        ]);
    }

    public function suspended(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'suspended',
            'suspended_at' => now(),
        ]);
    }

    public function featured(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_featured' => true,
            'rating' => fake()->randomFloat(2, 4.5, 5.0),
            'reviews_count' => fake()->numberBetween(20, 100),
        ]);
    }
}
