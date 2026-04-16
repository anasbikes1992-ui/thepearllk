<?php

namespace Database\Factories;

use App\Models\Payment;
use App\Models\Booking;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class PaymentFactory extends Factory
{
    protected $model = Payment::class;

    public function definition(): array
    {
        $amount = fake()->randomFloat(2, 50, 500);

        return [
            'booking_id' => Booking::factory(),
            'payment_reference' => 'PAY-' . strtoupper(Str::random(10)),
            'amount' => $amount,
            'currency' => 'USD',
            'payment_method' => fake()->randomElement(['card', 'paypal', 'bank_transfer']),
            'status' => fake()->randomElement(['pending', 'completed', 'failed', 'refunded']),
            'transaction_id' => 'TXN-' . strtoupper(Str::random(12)),
            'gateway' => fake()->randomElement(['stripe', 'paypal']),
        ];
    }

    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'completed',
            'paid_at' => fake()->dateTimeBetween('-30 days', 'now'),
        ]);
    }

    public function refunded(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'refunded',
            'paid_at' => fake()->dateTimeBetween('-30 days', '-5 days'),
            'refunded_at' => fake()->dateTimeBetween('-5 days', 'now'),
        ]);
    }
}
