<?php

namespace Database\Seeders;

use App\Models\Vertical;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class VerticalSeeder extends Seeder
{
    public function run(): void
    {
        $verticals = [
            [
                'name' => 'Accommodations',
                'slug' => 'accommodations',
                'description' => 'Hotels, vacation rentals, hostels, and other lodging options.',
                'icon' => '🏨',
                'color' => '#3B82F6',
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'name' => 'Transportation',
                'slug' => 'transportation',
                'description' => 'Car rentals, ride-sharing, and transportation services.',
                'icon' => '🚗',
                'color' => '#10B981',
                'is_active' => true,
                'sort_order' => 2,
            ],
            [
                'name' => 'Food & Dining',
                'slug' => 'food-dining',
                'description' => 'Restaurants, cafes, catering, and food delivery services.',
                'icon' => '🍽️',
                'color' => '#F59E0B',
                'is_active' => true,
                'sort_order' => 3,
            ],
            [
                'name' => 'Health & Wellness',
                'slug' => 'health-wellness',
                'description' => 'Spas, gyms, salons, and wellness centers.',
                'icon' => '💆',
                'color' => '#8B5CF6',
                'is_active' => true,
                'sort_order' => 4,
            ],
            [
                'name' => 'Professional Services',
                'slug' => 'professional-services',
                'description' => 'Consulting, legal, accounting, and business services.',
                'icon' => '💼',
                'color' => '#EF4444',
                'is_active' => true,
                'sort_order' => 5,
            ],
            [
                'name' => 'Home Services',
                'slug' => 'home-services',
                'description' => 'Cleaning, repairs, maintenance, and home improvement.',
                'icon' => '🔧',
                'color' => '#06B6D4',
                'is_active' => true,
                'sort_order' => 6,
            ],
            [
                'name' => 'Events & Entertainment',
                'slug' => 'events-entertainment',
                'description' => 'Event planning, photography, DJs, and entertainment services.',
                'icon' => '🎉',
                'color' => '#EC4899',
                'is_active' => true,
                'sort_order' => 7,
            ],
            [
                'name' => 'Education & Learning',
                'slug' => 'education-learning',
                'description' => 'Tutoring, courses, workshops, and educational services.',
                'icon' => '📚',
                'color' => '#14B8A6',
                'is_active' => true,
                'sort_order' => 8,
            ],
        ];

        foreach ($verticals as $vertical) {
            Vertical::create($vertical);
        }
    }
}
