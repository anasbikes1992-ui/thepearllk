<?php

namespace Database\Seeders;

use App\Models\Review;
use App\Models\Booking;
use Illuminate\Database\Seeder;

class ReviewSeeder extends Seeder
{
    public function run(): void
    {
        $completedBookings = Booking::where('status', 'completed')->get();
        
        if ($completedBookings->isEmpty()) {
            $this->command->warn('No completed bookings found. Create bookings first.');
            return;
        }

        // Create reviews for 60% of completed bookings
        $reviewCount = (int) ($completedBookings->count() * 0.6);
        
        $selectedBookings = $completedBookings->random(min($reviewCount, $completedBookings->count()));
        
        foreach ($selectedBookings as $booking) {
            // 90% get good ratings (4-5 stars)
            if (rand(1, 100) <= 90) {
                $review = Review::factory()->create([
                    'user_id' => $booking->user_id,
                    'listing_id' => $booking->listing_id,
                    'booking_id' => $booking->id,
                    'rating' => rand(4, 5),
                ]);
            } else {
                // 10% get low ratings (1-3 stars)
                $review = Review::factory()->withLowRating()->create([
                    'user_id' => $booking->user_id,
                    'listing_id' => $booking->listing_id,
                    'booking_id' => $booking->id,
                ]);
            }

            // 70% of reviews get responses from providers
            if (rand(1, 100) <= 70) {
                $review->update([
                    'response' => fake()->paragraph(),
                    'responded_at' => now(),
                ]);
            }

            // 5% of reviews are flagged
            if (rand(1, 100) <= 5) {
                $review->update([
                    'is_flagged' => true,
                    'flag_reason' => fake()->sentence(),
                    'flagged_at' => now(),
                ]);
            }
        }
    }
}
