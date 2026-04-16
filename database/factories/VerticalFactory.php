<?php

namespace Database\Factories;

use App\Models\Vertical;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class VerticalFactory extends Factory
{
    protected $model = Vertical::class;

    public function definition(): array
    {
        $name = fake()->unique()->randomElement([
            'Vehicles',
            'Properties',
            'Services',
            'Events',
            'Sports',
            'Beauty',
            'Healthcare',
            'Wellness',
        ]);

        return [
            'name' => $name,
            'slug' => Str::slug($name),
            'description' => fake()->paragraph(2),
            'icon' => fake()->randomElement(['car', 'home', 'wrench', 'calendar', 'dumbbell', 'scissors', 'heart', 'spa']),
            'color' => fake()->hexColor(),
            'is_active' => true,
            'sort_order' => fake()->numberBetween(1, 10),
        ];
    }
}
