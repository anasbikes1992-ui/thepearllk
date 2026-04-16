<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\User;
use App\Models\Listing;
use Illuminate\Database\Seeder;

class BookingSeeder extends Seeder
{
    public function run(): void
    {
        $customers = User::where('role', 'customer')->get();
        $listings = Listing::where('status', 'active')->get();
        
        if ($customers->isEmpty() || $listings->isEmpty()) {
            $this->command->warn('Not enough customers or listings to create bookings.');
            return;
        }

        // Create 200 bookings with various statuses
        
        // 100 completed bookings
        for ($i = 0; $i < 100; $i++) {
            Booking::factory()->completed()->create([
                'user_id' => $customers->random()->id,
                'listing_id' => $listings->random()->id,
            ]);
        }

        // 40 confirmed bookings
        for ($i = 0; $i < 40; $i++) {
            Booking::factory()->confirmed()->create([
                'user_id' => $customers->random()->id,
                'listing_id' => $listings->random()->id,
            ]);
        }

        // 30 pending bookings
        for ($i = 0; $i < 30; $i++) {
            Booking::factory()->pending()->create([
                'user_id' => $customers->random()->id,
                'listing_id' => $listings->random()->id,
            ]);
        }

        // 20 cancelled bookings
        for ($i = 0; $i < 20; $i++) {
            Booking::factory()->cancelled()->create([
                'user_id' => $customers->random()->id,
                'listing_id' => $listings->random()->id,
            ]);
        }

        // 10 disputed bookings
        for ($i = 0; $i < 10; $i++) {
            Booking::factory()->disputed()->create([
                'user_id' => $customers->random()->id,
                'listing_id' => $listings->random()->id,
            ]);
        }
    }
}
