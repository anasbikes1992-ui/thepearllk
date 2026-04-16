<?php

namespace Database\Factories;

use App\Models\Booking;
use App\Models\User;
use App\Models\Listing;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class BookingFactory extends Factory
{
    protected $model = Booking::class;

    public function definition(): array
    {
        $startDate = fake()->dateTimeBetween('-60 days', '+30 days');
        $duration = fake()->numberBetween(2, 8);
        $endDate = (clone $startDate)->modify("+{$duration} hours");
        
        $basePrice = fake()->randomFloat(2, 50, 300);
        $serviceFee = $basePrice * 0.15;
        $tax = $basePrice * 0.05;
        $total = $basePrice + $serviceFee + $tax;

        return [
            'user_id' => User::factory()->customer(),
            'listing_id' => Listing::factory(),
            'booking_reference' => 'BK-' . strtoupper(Str::random(8)),
            'start_date' => $startDate,
            'end_date' => $endDate,
            'guests_count' => fake()->numberBetween(1, 4),
            'base_price' => $basePrice,
            'service_fee' => $serviceFee,
            'tax' => $tax,
            'total_amount' => $total,
            'currency' => 'USD',
            'status' => fake()->randomElement(['pending', 'confirmed', 'completed', 'cancelled']),
            'special_requests' => fake()->optional(0.3)->sentence(),
            'cancelled_by' => null,
            'cancellation_reason' => null,
        ];
    }

    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'pending',
        ]);
    }

    public function confirmed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'confirmed',
            'confirmed_at' => now(),
        ]);
    }

    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'completed',
            'start_date' => fake()->dateTimeBetween('-30 days', '-1 day'),
            'end_date' => fake()->dateTimeBetween('-30 days', '-1 day'),
            'confirmed_at' => fake()->dateTimeBetween('-31 days', '-2 days'),
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'cancelled',
            'cancelled_at' => now(),
            'cancelled_by' => fake()->randomElement(['customer', 'provider', 'admin']),
            'cancellation_reason' => fake()->sentence(),
        ]);
    }
}
