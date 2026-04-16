<?php

namespace App\Jobs;

use App\Models\SubscriptionTransaction;
use App\Services\NotificationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SubscriptionRetryJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(NotificationService $notificationService): void
    {
        Log::info('SubscriptionRetryJob started');

        // Get failed transactions ready for retry
        $transactions = SubscriptionTransaction::query()
            ->where('payment_status', 'failed')
            ->where('retry_count', '<', 3)
            ->where('next_retry_at', '<=', now())
            ->with('subscription.user.wallet')
            ->get();

        foreach ($transactions as $transaction) {
            $this->retryPayment($transaction, $notificationService);
        }

        Log::info('SubscriptionRetryJob completed', [
            'processed' => $transactions->count(),
        ]);
    }

    private function retryPayment(
        SubscriptionTransaction $transaction,
        NotificationService $notificationService
    ): void {
        DB::transaction(function () use ($transaction, $notificationService) {
            $subscription = $transaction->subscription;
            $user = $subscription->user;

            $retryCount = $transaction->retry_count + 1;

            try {
                if ($user->wallet->balance >= $transaction->amount) {
                    // Retry successful
                    $user->wallet->debit(
                        $transaction->amount,
                        'subscription_renewal',
                        "Subscription renewal retry {$retryCount} - {$subscription->subscription_type}"
                    );

                    $transaction->update([
                        'payment_status' => 'paid',
                        'paid_at' => now(),
                        'retry_count' => $retryCount,
                    ]);

                    // Renew subscription
                    $subscription->renew();

                    $notificationService->send(
                        $user,
                        'subscription_renewed',
                        'Subscription Payment Successful',
                        "Your {$subscription->subscription_type} subscription payment has been processed successfully.",
                        $subscription,
                        "pearlhub://subscriptions/{$subscription->id}"
                    );

                    Log::info('Subscription retry successful', [
                        'transaction_id' => $transaction->id,
                        'retry_count' => $retryCount,
                    ]);
                } else {
                    // Still insufficient - schedule next retry or suspend
                    if ($retryCount >= 3) {
                        // Max retries reached - suspend subscription
                        $subscription->update(['status' => 'suspended']);

                        $transaction->update([
                            'retry_count' => $retryCount,
                            'failure_reason' => 'Max retry attempts reached',
                        ]);

                        $notificationService->send(
                            $user,
                            'subscription_suspended',
                            'Subscription Suspended',
                            "Your {$subscription->subscription_type} subscription has been suspended after multiple failed payment attempts.",
                            $subscription,
                            "pearlhub://subscriptions/{$subscription->id}"
                        );

                        Log::warning('Subscription suspended after max retries', [
                            'subscription_id' => $subscription->id,
                            'transaction_id' => $transaction->id,
                        ]);
                    } else {
                        // Schedule next retry
                        $transaction->update([
                            'retry_count' => $retryCount,
                            'next_retry_at' => now()->addHours(24),
                            'failure_reason' => "Insufficient balance - retry {$retryCount}/3",
                        ]);

                        $notificationService->send(
                            $user,
                            'subscription_payment_retry',
                            'Subscription Payment Retry',
                            "We will retry your {$subscription->subscription_type} subscription payment in 24 hours (attempt {$retryCount}/3).",
                            $subscription,
                            "pearlhub://wallet"
                        );

                        Log::info('Subscription retry scheduled', [
                            'transaction_id' => $transaction->id,
                            'retry_count' => $retryCount,
                            'next_retry_at' => now()->addHours(24),
                        ]);
                    }
                }
            } catch (\Exception $e) {
                Log::error('Subscription retry exception', [
                    'transaction_id' => $transaction->id,
                    'error' => $e->getMessage(),
                ]);
            }
        });
    }
}
