<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Vertical;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            'Accommodations' => ['Hotels', 'Vacation Rentals', 'Hostels', 'Resorts', 'Bed & Breakfast'],
            'Transportation' => ['Car Rental', 'Ride Sharing', 'Airport Transfer', 'Chauffeur Service', 'Bike Rental'],
            'Food & Dining' => ['Fine Dining', 'Casual Dining', 'Fast Food', 'Catering', 'Food Delivery'],
            'Health & Wellness' => ['Spa & Massage', 'Fitness Centers', 'Salons & Barbershops', 'Yoga Studios', 'Medical Services'],
            'Professional Services' => ['Consulting', 'Legal Services', 'Accounting', 'Marketing', 'IT Services'],
            'Home Services' => ['Cleaning', 'Plumbing', 'Electrical', 'Gardening', 'Painting'],
            'Events & Entertainment' => ['Wedding Planning', 'Photography', 'DJ Services', 'Catering', 'Venues'],
            'Education & Learning' => ['Tutoring', 'Language Classes', 'Music Lessons', 'Cooking Classes', 'Online Courses'],
        ];

        foreach ($categories as $verticalName => $categoryNames) {
            $vertical = Vertical::where('name', $verticalName)->first();
            
            if ($vertical) {
                foreach ($categoryNames as $index => $categoryName) {
                    Category::create([
                        'vertical_id' => $vertical->id,
                        'name' => $categoryName,
                        'slug' => Str::slug($categoryName),
                        'description' => "Professional {$categoryName} services",
                        'icon' => '📌',
                        'is_active' => true,
                        'sort_order' => $index + 1,
                    ]);
                }
            }
        }
    }
}
