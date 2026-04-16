<?php

namespace Database\Seeders;

use App\Models\Payment;
use App\Models\Booking;
use Illuminate\Database\Seeder;

class PaymentSeeder extends Seeder
{
    public function run(): void
    {
        // Get completed and confirmed bookings that should have payments
        $bookings = Booking::whereIn('status', ['completed', 'confirmed'])->get();
        
        if ($bookings->isEmpty()) {
            $this->command->warn('No completed or confirmed bookings found.');
            return;
        }

        foreach ($bookings as $booking) {
            // Create completed payment for completed bookings
            if ($booking->status === 'completed') {
                Payment::factory()->create([
                    'user_id' => $booking->user_id,
                    'booking_id' => $booking->id,
                    'amount' => $booking->total_amount,
                ]);
            } else {
                // Create pending payment for confirmed bookings
                Payment::factory()->pending()->create([
                    'user_id' => $booking->user_id,
                    'booking_id' => $booking->id,
                    'amount' => $booking->total_amount,
                ]);
            }
        }

        // Create some failed payments
        Payment::factory()->failed()->count(10)->create();

        // Create some refunded payments
        $completedPayments = Payment::where('status', 'completed')->take(5)->get();
        foreach ($completedPayments as $payment) {
            $payment->update([
                'status' => 'refunded',
                'refunded_at' => now(),
            ]);
        }
    }
}
