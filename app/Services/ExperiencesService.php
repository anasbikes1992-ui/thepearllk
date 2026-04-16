<?php

namespace App\Services;

use App\Models\ExperienceBooking;
use App\Models\ExperienceListing;
use App\Models\User;
use Illuminate\Support\Str;

class ExperiencesService
{
    public function __construct(
        private PaymentService $paymentService,
        private NotificationService $notificationService
    ) {}

    public function createBooking(User $customer, ExperienceListing $listing, array $data): ExperienceBooking
    {
        // Check provider subscription is active
        if (!$listing->provider->subscription_active) {
            throw new \Exception('Provider subscription is not active');
        }
        
        $participants = $data['participants'];
        $totalPrice = $listing->price_per_person * $participants;
        
        // Platform fee (typically 10%)
        $platformFee = $totalPrice * (config('business.experience_platform_fee_rate', 10) / 100);
        $providerEarnings = $totalPrice - $platformFee;
        
        $booking = ExperienceBooking::create([
            'booking_number' => 'EXP-' . strtoupper(Str::random(10)),
            'experience_listing_id' => $listing->id,
            'customer_id' => $customer->id,
            'provider_id' => $listing->provider_id,
            'booking_date' => $data['booking_date'],
            'start_time' => $data['start_time'] ?? $listing->start_time,
            'participants' => $participants,
            'price_per_person' => $listing->price_per_person,
            'total_price' => $totalPrice,
            'platform_fee' => $platformFee,
            'provider_earnings' => $providerEarnings,
            'participant_details' => $data['participant_details'] ?? null,
            'special_requests' => $data['special_requests'] ?? null,
            'status' => 'pending',
            'payment_status' => 'pending',
        ]);
        
        // Create payment
        $this->paymentService->createPayment($customer, [
            'payable_type' => ExperienceBooking::class,
            'payable_id' => $booking->id,
            'amount' => $totalPrice,
            'payee_id' => $listing->provider->user_id,
        ]);
        
        // Update availability
        $this->updateAvailability($listing, $data['booking_date'], $participants);
        
        $this->notificationService->notifyNewBooking($booking);
        
        return $booking->fresh();
    }

    private function updateAvailability(ExperienceListing $listing, string $date, int $participants): void
    {
        $availability = $listing->availability()
            ->where('date', $date)
            ->first();
        
        if ($availability) {
            $availability->increment('booked_spots', $participants);
            
            if ($availability->booked_spots >= $availability->available_spots) {
                $availability->update(['is_available' => false]);
            }
        }
    }

    public function confirmBooking(ExperienceBooking $booking): void
    {
        $booking->update([
            'status' => 'confirmed',
            'confirmed_at' => now(),
        ]);
        
        $this->notificationService->notifyBookingConfirmed($booking);
    }

    public function startExperience(ExperienceBooking $booking): void
    {
        $booking->update([
            'status' => 'in_progress',
            'started_at' => now(),
        ]);
    }

    public function completeExperience(ExperienceBooking $booking): void
    {
        $booking->update([
            'status' => 'completed',
            'completed_at' => now(),
        ]);
        
        // Release earnings
        $walletService = app(WalletService::class);
        $walletService->credit(
            $booking->provider->user,
            $booking->provider_earnings,
            'booking_earnings',
            $booking
        );
    }
}
