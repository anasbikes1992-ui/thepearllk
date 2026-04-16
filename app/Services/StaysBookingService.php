<?php

namespace App\Services;

use App\Models\StaysBooking;
use App\Models\StaysListing;
use App\Models\User;
use Illuminate\Support\Str;
use Carbon\Carbon;

class StaysBookingService
{
    public function __construct(
        private PaymentService $paymentService,
        private NotificationService $notificationService
    ) {}

    public function calculatePricing(StaysListing $listing, array $data): array
    {
        $checkIn = Carbon::parse($data['check_in']);
        $checkOut = Carbon::parse($data['check_out']);
        $nights = $checkIn->diffInDays($checkOut);
        
        $basePrice = $listing->price_per_night * $nights;
        
        // Apply VAT (12% default from env)
        $vatRate = $listing->vat_rate ?? config('business.vat_rate', 12);
        $vatAmount = $basePrice * ($vatRate / 100);
        
        // Apply tourism tax (1% default)
        $tourismTaxRate = $listing->tourism_tax_rate ?? config('business.tourism_tax_rate', 1);
        $tourismTax = $basePrice * ($tourismTaxRate / 100);
        
        // Service charge if applicable
        $serviceCharge = 0;
        if ($listing->service_charge_percentage) {
            $serviceCharge = $basePrice * ($listing->service_charge_percentage / 100);
        }
        
        // Airport transfer bundle
        $airportTransferFee = 0;
        if (($data['airport_transfer'] ?? false) && $listing->airport_transfer_available) {
            $airportTransferFee = $listing->airport_transfer_price;
        }
        
        // Platform fee (typically 10% of base)
        $platformFee = $basePrice * (config('business.platform_fee_rate', 10) / 100);
        
        $totalPrice = $basePrice + $vatAmount + $tourismTax + $serviceCharge + $airportTransferFee;
        $providerEarnings = $totalPrice - $platformFee;
        
        return [
            'nights' => $nights,
            'base_price' => $basePrice,
            'vat_amount' => $vatAmount,
            'tourism_tax' => $tourismTax,
            'service_charge' => $serviceCharge,
            'airport_transfer_fee' => $airportTransferFee,
            'platform_fee' => $platformFee,
            'total_price' => $totalPrice,
            'provider_earnings' => $providerEarnings,
        ];
    }

    public function createBooking(User $customer, StaysListing $listing, array $data): StaysBooking
    {
        $pricing = $this->calculatePricing($listing, $data);
        
        $booking = StaysBooking::create([
            'booking_number' => 'STY-' . strtoupper(Str::random(10)),
            'stays_listing_id' => $listing->id,
            'customer_id' => $customer->id,
            'provider_id' => $listing->user_id,
            'check_in' => $data['check_in'],
            'check_out' => $data['check_out'],
            'guests' => $data['guests'],
            'nights' => $pricing['nights'],
            'base_price' => $pricing['base_price'],
            'vat_amount' => $pricing['vat_amount'],
            'tourism_tax' => $pricing['tourism_tax'],
            'service_charge' => $pricing['service_charge'],
            'airport_transfer_included' => $data['airport_transfer'] ?? false,
            'airport_transfer_fee' => $pricing['airport_transfer_fee'],
            'platform_fee' => $pricing['platform_fee'],
            'total_price' => $pricing['total_price'],
            'provider_earnings' => $pricing['provider_earnings'],
            'status' => 'pending',
            'payment_status' => 'pending',
            'special_requests' => $data['special_requests'] ?? null,
        ]);
        
        // Create pending payment
        $this->paymentService->createPayment($customer, [
            'payable_type' => StaysBooking::class,
            'payable_id' => $booking->id,
            'amount' => $pricing['total_price'],
            'payee_id' => $listing->user_id,
        ]);
        
        // Notify provider
        $this->notificationService->notifyNewBooking($booking);
        
        return $booking->fresh();
    }

    public function confirmBooking(StaysBooking $booking): void
    {
        $booking->update([
            'status' => 'confirmed',
            'confirmed_at' => now(),
        ]);
        
        $this->notificationService->notifyBookingConfirmed($booking);
    }

    public function checkIn(StaysBooking $booking): void
    {
        $booking->update([
            'status' => 'checked_in',
            'checked_in_at' => now(),
        ]);
    }

    public function checkOut(StaysBooking $booking): void
    {
        $booking->update([
            'status' => 'completed',
            'checked_out_at' => now(),
        ]);
        
        // Release earnings to provider
        $this->releaseEarnings($booking);
    }

    private function releaseEarnings(StaysBooking $booking): void
    {
        // Transfer from platform to provider wallet
        $walletService = app(WalletService::class);
        $walletService->credit(
            $booking->provider,
            $booking->provider_earnings,
            'booking_earnings',
            $booking
        );
    }
}
