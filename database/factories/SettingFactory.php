<?php

namespace Database\Factories;

use App\Models\Setting;
use Illuminate\Database\Eloquent\Factories\Factory;

class SettingFactory extends Factory
{
    protected $model = Setting::class;

    public function definition(): array
    {
        return [
            'category' => fake()->randomElement(['general', 'payment', 'features', 'security', 'api']),
            'key' => fake()->unique()->word(),
            'value' => fake()->word(),
            'type' => fake()->randomElement(['string', 'boolean', 'integer', 'json']),
        ];
    }
}
