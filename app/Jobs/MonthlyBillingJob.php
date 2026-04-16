<?php

namespace App\Jobs;

use App\Models\ExperienceListing;
use App\Models\SmeListing;
use App\Models\VehicleListing;
use App\Services\NotificationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class MonthlyBillingJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(NotificationService $notificationService): void
    {
        Log::info('MonthlyBillingJob started');

        // Renew vehicle listing subscriptions
        $this->renewVehicleSubscriptions($notificationService);

        // Renew experience listing subscriptions
        $this->renewExperienceSubscriptions($notificationService);

        // Renew SME premium subscriptions
        $this->renewSmeSubscriptions($notificationService);

        Log::info('MonthlyBillingJob completed');
    }

    private function renewVehicleSubscriptions(NotificationService $notificationService): void
    {
        $vehicles = VehicleListing::query()
            ->where('is_subscribed', true)
            ->where(function ($query) {
                $query->whereNull('subscription_paid_until')
                    ->orWhere('subscription_paid_until', '<', now()->toDateString());
            })
            ->with('owner.wallet')
            ->get();

        foreach ($vehicles as $vehicle) {
            DB::transaction(function () use ($vehicle, $notificationService) {
                $amount = 9500; // 9500 LKR per month

                if ($vehicle->owner->wallet->balance >= $amount) {
                    // Debit wallet
                    $vehicle->owner->wallet->debit(
                        $amount,
                        'vehicle_subscription',
                        "Monthly subscription for {$vehicle->title}"
                    );

                    // Extend subscription
                    $vehicle->update([
                        'subscription_paid_until' => now()->addMonth()->toDateString(),
                    ]);

                    // Send success notification
                    $notificationService->send(
                        $vehicle->owner,
                        'subscription_renewed',
                        'Vehicle Subscription Renewed',
                        "Your vehicle subscription for {$vehicle->title} has been renewed successfully.",
                        $vehicle,
                        "pearlhub://vehicles/{$vehicle->id}"
                    );

                    Log::info('Vehicle subscription renewed', [
                        'vehicle_id' => $vehicle->id,
                        'amount' => $amount,
                    ]);
                } else {
                    // Insufficient balance - deactivate subscription
                    $vehicle->update([
                        'is_subscribed' => false,
                        'is_active' => false,
                    ]);

                    // Send failure notification
                    $notificationService->send(
                        $vehicle->owner,
                        'subscription_failed',
                        'Vehicle Subscription Failed',
                        "Your vehicle subscription for {$vehicle->title} could not be renewed due to insufficient wallet balance.",
                        $vehicle,
                        "pearlhub://wallet"
                    );

                    Log::warning('Vehicle subscription failed - insufficient balance', [
                        'vehicle_id' => $vehicle->id,
                        'required' => $amount,
                        'balance' => $vehicle->owner->wallet->balance,
                    ]);
                }
            });
        }
    }

    private function renewExperienceSubscriptions(NotificationService $notificationService): void
    {
        $experiences = ExperienceListing::query()
            ->where('is_subscribed', true)
            ->where(function ($query) {
                $query->whereNull('subscription_paid_until')
                    ->orWhere('subscription_paid_until', '<', now()->toDateString());
            })
            ->with('provider.wallet')
            ->get();

        foreach ($experiences as $experience) {
            DB::transaction(function () use ($experience, $notificationService) {
                $amount = 29500; // 29500 LKR per month

                if ($experience->provider->wallet->balance >= $amount) {
                    $experience->provider->wallet->debit(
                        $amount,
                        'experience_subscription',
                        "Monthly subscription for {$experience->title}"
                    );

                    $experience->update([
                        'subscription_paid_until' => now()->addMonth()->toDateString(),
                    ]);

                    $notificationService->send(
                        $experience->provider,
                        'subscription_renewed',
                        'Experience Subscription Renewed',
                        "Your experience subscription for {$experience->title} has been renewed successfully.",
                        $experience,
                        "pearlhub://experiences/{$experience->id}"
                    );

                    Log::info('Experience subscription renewed', [
                        'experience_id' => $experience->id,
                        'amount' => $amount,
                    ]);
                } else {
                    $experience->update([
                        'is_subscribed' => false,
                        'is_active' => false,
                    ]);

                    $notificationService->send(
                        $experience->provider,
                        'subscription_failed',
                        'Experience Subscription Failed',
                        "Your experience subscription for {$experience->title} could not be renewed due to insufficient wallet balance.",
                        $experience,
                        "pearlhub://wallet"
                    );

                    Log::warning('Experience subscription failed - insufficient balance', [
                        'experience_id' => $experience->id,
                        'required' => $amount,
                        'balance' => $experience->provider->wallet->balance,
                    ]);
                }
            });
        }
    }

    private function renewSmeSubscriptions(NotificationService $notificationService): void
    {
        $smeListings = SmeListing::query()
            ->where('is_premium', true)
            ->where(function ($query) {
                $query->whereNull('premium_paid_until')
                    ->orWhere('premium_paid_until', '<', now()->toDateString());
            })
            ->with('owner.wallet')
            ->get();

        foreach ($smeListings as $smeListing) {
            DB::transaction(function () use ($smeListing, $notificationService) {
                $amount = 6500; // 6500 LKR per month

                if ($smeListing->owner->wallet->balance >= $amount) {
                    $smeListing->owner->wallet->debit(
                        $amount,
                        'sme_premium_subscription',
                        "Monthly premium subscription for {$smeListing->business_name}"
                    );

                    $smeListing->update([
                        'premium_paid_until' => now()->addMonth()->toDateString(),
                    ]);

                    $notificationService->send(
                        $smeListing->owner,
                        'subscription_renewed',
                        'SME Premium Renewed',
                        "Your SME premium subscription for {$smeListing->business_name} has been renewed successfully.",
                        $smeListing,
                        "pearlhub://sme/{$smeListing->id}"
                    );

                    Log::info('SME premium subscription renewed', [
                        'sme_listing_id' => $smeListing->id,
                        'amount' => $amount,
                    ]);
                } else {
                    // Downgrade to free tier
                    $smeListing->update([
                        'is_premium' => false,
                    ]);

                    // Deactivate all products (premium-only feature)
                    $smeListing->products()->update(['is_active' => false]);

                    $notificationService->send(
                        $smeListing->owner,
                        'subscription_downgraded',
                        'SME Premium Downgraded',
                        "Your SME premium subscription for {$smeListing->business_name} has been downgraded to free tier due to insufficient wallet balance.",
                        $smeListing,
                        "pearlhub://wallet"
                    );

                    Log::warning('SME premium subscription downgraded - insufficient balance', [
                        'sme_listing_id' => $smeListing->id,
                        'required' => $amount,
                        'balance' => $smeListing->owner->wallet->balance,
                    ]);
                }
            });
        }
    }
}
