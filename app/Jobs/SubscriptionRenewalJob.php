<?php

namespace App\Jobs;

use App\Models\Subscription;
use App\Models\SubscriptionTransaction;
use App\Services\NotificationService;
use App\Services\WebxPayService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SubscriptionRenewalJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(
        WebxPayService $paymentService,
        NotificationService $notificationService
    ): void {
        Log::info('SubscriptionRenewalJob started');

        // Get subscriptions needing renewal (within 3-day window)
        $subscriptions = Subscription::query()
            ->where('status', 'active')
            ->where('auto_renew', true)
            ->where('ends_at', '<=', now()->addDays(3))
            ->with('user.wallet')
            ->get();

        foreach ($subscriptions as $subscription) {
            $this->processRenewal($subscription, $paymentService, $notificationService);
        }

        Log::info('SubscriptionRenewalJob completed', [
            'processed' => $subscriptions->count(),
        ]);
    }

    private function processRenewal(
        Subscription $subscription,
        WebxPayService $paymentService,
        NotificationService $notificationService
    ): void {
        DB::transaction(function () use ($subscription, $paymentService, $notificationService) {
            // Create transaction record
            $transaction = SubscriptionTransaction::create([
                'subscription_id' => $subscription->id,
                'transaction_number' => 'SUB-' . strtoupper(uniqid()),
                'amount' => $subscription->amount,
                'payment_method' => 'wallet',
                'payment_status' => 'pending',
            ]);

            try {
                // Attempt wallet debit
                if ($subscription->user->wallet->balance >= $subscription->amount) {
                    $subscription->user->wallet->debit(
                        $subscription->amount,
                        'subscription_renewal',
                        "Subscription renewal - {$subscription->subscription_type}"
                    );

                    // Mark transaction as paid
                    $transaction->update([
                        'payment_status' => 'paid',
                        'paid_at' => now(),
                    ]);

                    // Renew subscription
                    $subscription->renew();

                    // Send success notification
                    $notificationService->send(
                        $subscription->user,
                        'subscription_renewed',
                        'Subscription Renewed',
                        "Your {$subscription->subscription_type} subscription has been renewed successfully.",
                        $subscription,
                        "pearlhub://subscriptions/{$subscription->id}"
                    );

                    Log::info('Subscription renewed successfully', [
                        'subscription_id' => $subscription->id,
                        'transaction_id' => $transaction->id,
                    ]);
                } else {
                    // Insufficient balance - schedule retry
                    $transaction->update([
                        'payment_status' => 'failed',
                        'failed_at' => now(),
                        'failure_reason' => 'Insufficient wallet balance',
                        'retry_count' => 1,
                        'next_retry_at' => now()->addHours(24),
                    ]);

                    // Send failure notification
                    $notificationService->send(
                        $subscription->user,
                        'subscription_payment_failed',
                        'Subscription Payment Failed',
                        "Your {$subscription->subscription_type} subscription renewal failed due to insufficient wallet balance. We will retry in 24 hours.",
                        $subscription,
                        "pearlhub://wallet"
                    );

                    Log::warning('Subscription renewal failed - insufficient balance', [
                        'subscription_id' => $subscription->id,
                        'transaction_id' => $transaction->id,
                        'required' => $subscription->amount,
                        'balance' => $subscription->user->wallet->balance,
                    ]);
                }
            } catch (\Exception $e) {
                $transaction->update([
                    'payment_status' => 'failed',
                    'failed_at' => now(),
                    'failure_reason' => $e->getMessage(),
                    'retry_count' => 1,
                    'next_retry_at' => now()->addHours(24),
                ]);

                Log::error('Subscription renewal exception', [
                    'subscription_id' => $subscription->id,
                    'error' => $e->getMessage(),
                ]);
            }
        });
    }
}
