<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserFactory extends Factory
{
    protected $model = User::class;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->phoneNumber(),
            'email_verified_at' => now(),
            'phone_verified_at' => now(),
            'password' => Hash::make('password'),
            'role' => fake()->randomElement(['customer', 'provider']),
            'status' => 'active',
            'avatar' => fake()->imageUrl(200, 200, 'people'),
            'bio' => fake()->paragraph(2),
            'date_of_birth' => fake()->date('Y-m-d', '-25 years'),
            'gender' => fake()->randomElement(['male', 'female', 'other']),
            'language' => fake()->randomElement(['en', 'ar', 'zh', 'es', 'fr']),
            'timezone' => 'UTC',
            'is_verified' => true,
            'verification_score' => fake()->numberBetween(60, 100),
            'remember_token' => Str::random(10),
        ];
    }

    public function customer(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => 'customer',
        ]);
    }

    public function provider(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => 'provider',
            'verification_score' => fake()->numberBetween(75, 100),
        ]);
    }

    public function admin(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => 'admin',
            'is_verified' => true,
            'verification_score' => 100,
        ]);
    }

    public function suspended(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'suspended',
            'suspended_at' => now(),
        ]);
    }

    public function banned(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'banned',
            'banned_at' => now(),
        ]);
    }
}
