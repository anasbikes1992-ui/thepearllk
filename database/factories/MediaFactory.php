<?php

namespace Database\Factories;

use App\Models\Media;
use App\Models\Listing;
use Illuminate\Database\Eloquent\Factories\Factory;

class MediaFactory extends Factory
{
    protected $model = Media::class;

    public function definition(): array
    {
        $type = fake()->randomElement(['image', 'video']);

        return [
            'mediable_id' => Listing::factory(),
            'mediable_type' => 'App\\Models\\Listing',
            'file_url' => $type === 'image' 
                ? fake()->imageUrl(800, 600, 'business')
                : 'https://example.com/videos/' . fake()->uuid() . '.mp4',
            'file_type' => $type,
            'file_size' => fake()->numberBetween(100000, 5000000),
            'mime_type' => $type === 'image' ? 'image/jpeg' : 'video/mp4',
            'sort_order' => fake()->numberBetween(1, 10),
        ];
    }

    public function image(): static
    {
        return $this->state(fn (array $attributes) => [
            'file_type' => 'image',
            'file_url' => fake()->imageUrl(800, 600, 'business'),
            'mime_type' => 'image/jpeg',
        ]);
    }

    public function video(): static
    {
        return $this->state(fn (array $attributes) => [
            'file_type' => 'video',
            'file_url' => 'https://example.com/videos/' . fake()->uuid() . '.mp4',
            'mime_type' => 'video/mp4',
        ]);
    }
}
