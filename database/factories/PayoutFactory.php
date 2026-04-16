<?php

namespace Database\Factories;

use App\Models\Payout;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class PayoutFactory extends Factory
{
    protected $model = Payout::class;

    public function definition(): array
    {
        $amount = fake()->randomFloat(2, 100, 2000);

        return [
            'user_id' => User::factory()->provider(),
            'payout_reference' => 'PO-' . strtoupper(Str::random(8)),
            'amount' => $amount,
            'currency' => 'USD',
            'status' => fake()->randomElement(['pending', 'approved', 'completed', 'rejected']),
            'payment_method' => fake()->randomElement(['bank_transfer', 'paypal', 'stripe']),
            'account_details' => fake()->iban(),
        ];
    }

    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'pending',
        ]);
    }

    public function approved(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'approved',
            'approved_at' => fake()->dateTimeBetween('-5 days', 'now'),
            'approved_by' => 1, // Admin user
        ]);
    }

    public function processing(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'processing',
            'approved_at' => fake()->dateTimeBetween('-3 days', '-1 day'),
            'approved_by' => 1,
            'processing_started_at' => fake()->dateTimeBetween('-1 day', 'now'),
        ]);
    }

    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'completed',
            'approved_at' => fake()->dateTimeBetween('-10 days', '-5 days'),
            'approved_by' => 1,
            'processing_started_at' => fake()->dateTimeBetween('-5 days', '-2 days'),
            'completed_at' => fake()->dateTimeBetween('-2 days', 'now'),
            'transaction_id' => 'TXN-' . strtoupper(Str::random(12)),
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'rejected',
            'rejected_at' => fake()->dateTimeBetween('-5 days', 'now'),
            'rejected_by' => 1,
            'rejection_reason' => fake()->sentence(),
        ]);
    }
}
