<?php

namespace Database\Seeders;

use App\Models\Listing;
use App\Models\User;
use App\Models\Vertical;
use App\Models\Category;
use Illuminate\Database\Seeder;

class ListingSeeder extends Seeder
{
    public function run(): void
    {
        $providers = User::where('role', 'provider')->get();
        
        if ($providers->isEmpty()) {
            $this->command->warn('No providers found. Creating some test providers first...');
            $providers = User::factory()->provider()->count(10)->create();
        }

        $verticals = Vertical::all();
        
        foreach ($verticals as $vertical) {
            $categories = Category::where('vertical_id', $vertical->id)->get();
            
            // Create 8-12 listings per vertical
            $count = rand(8, 12);
            
            for ($i = 0; $i < $count; $i++) {
                $provider = $providers->random();
                $category = $categories->random();
                
                $listing = Listing::factory()->create([
                    'user_id' => $provider->id,
                    'vertical_id' => $vertical->id,
                    'category_id' => $category->id,
                ]);

                // 20% of listings are featured
                if (rand(1, 100) <= 20) {
                    $listing->update(['is_featured' => true]);
                }

                // 10% of listings are pending/draft
                if (rand(1, 100) <= 10) {
                    $listing->update(['status' => rand(0, 1) ? 'pending' : 'draft']);
                }
            }
        }

        // Create some suspended listings
        Listing::factory()->suspended()->count(3)->create();
    }
}
