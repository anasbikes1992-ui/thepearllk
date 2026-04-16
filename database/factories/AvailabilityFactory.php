<?php

namespace Database\Factories;

use App\Models\Availability;
use App\Models\Listing;
use Illuminate\Database\Eloquent\Factories\Factory;

class AvailabilityFactory extends Factory
{
    protected $model = Availability::class;

    public function definition(): array
    {
        $startDate = fake()->dateTimeBetween('now', '+3 months');
        $endDate = (clone $startDate)->modify('+' . fake()->numberBetween(1, 30) . ' days');

        return [
            'listing_id' => Listing::factory(),
            'start_date' => $startDate,
            'end_date' => $endDate,
            'is_available' => true,
        ];
    }

    public function unavailable(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_available' => false,
        ]);
    }
}
