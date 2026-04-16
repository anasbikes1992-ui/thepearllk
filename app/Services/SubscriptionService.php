<?php

namespace App\Services;

use App\Models\Subscription;
use App\Models\SubscriptionTransaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SubscriptionService
{
    public function __construct(
        private NotificationService $notificationService,
        private WebxPayService $webxPayService
    ) {}

    public function createSubscription(
        User $user,
        string $type,
        string $interval,
        float $amount
    ): Subscription {
        $startsAt = Carbon::now();
        $endsAt = $this->calculateEndDate($startsAt, $interval);

        return DB::transaction(function () use ($user, $type, $interval, $amount, $startsAt, $endsAt) {
            $subscription = Subscription::create([
                'user_id' => $user->id,
                'type' => $type,
                'interval' => $interval,
                'amount' => $amount,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'status' => 'active',
                'auto_renew' => true,
            ]);

            Log::info('Subscription created', [
                'subscription_id' => $subscription->id,
                'user_id' => $user->id,
                'type' => $type,
                'interval' => $interval,
            ]);

            $this->notificationService->send(
                $user,
                'subscription_created',
                "Your {$type} subscription has been activated",
                [
                    'subscription_id' => $subscription->id,
                    'type' => $type,
                    'interval' => $interval,
                    'amount' => $amount,
                    'ends_at' => $endsAt->toDateString(),
                ]
            );

            return $subscription;
        });
    }

    public function checkRenewal(Subscription $subscription): bool
    {
        if (!$subscription->needsRenewal()) {
            return false;
        }

        try {
            return DB::transaction(function () use ($subscription) {
                $user = $subscription->user;

                // Create transaction record
                $transaction = SubscriptionTransaction::create([
                    'subscription_id' => $subscription->id,
                    'transaction_number' => 'SUB-' . strtoupper(uniqid()),
                    'amount' => $subscription->amount,
                    'payment_method' => 'wallet',
                    'payment_status' => 'pending',
                ]);

                // Attempt wallet payment
                if ($user->wallet->balance >= $subscription->amount) {
                    $user->wallet->debit(
                        $subscription->amount,
                        'subscription_renewal',
                        "Subscription renewal for {$subscription->type}"
                    );

                    $transaction->update([
                        'payment_status' => 'paid',
                        'paid_at' => now(),
                    ]);

                    $subscription->renew();

                    Log::info('Subscription renewed', [
                        'subscription_id' => $subscription->id,
                        'transaction_id' => $transaction->id,
                    ]);

                    $this->notificationService->send(
                        $user,
                        'subscription_renewed',
                        'Your subscription has been renewed successfully',
                        [
                            'subscription_id' => $subscription->id,
                            'amount' => $subscription->amount,
                            'ends_at' => $subscription->ends_at->toDateString(),
                        ]
                    );

                    return true;
                }

                // Payment failed - schedule retry
                $this->handleFailedPayment($subscription, 'Insufficient wallet balance', $transaction);

                return false;
            });
        } catch (\Exception $e) {
            Log::error('Subscription renewal failed', [
                'subscription_id' => $subscription->id,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    public function handleFailedPayment(
        Subscription $subscription,
        string $reason,
        ?SubscriptionTransaction $transaction = null
    ): void {
        $transaction = $transaction ?? SubscriptionTransaction::create([
            'subscription_id' => $subscription->id,
            'transaction_number' => 'SUB-' . strtoupper(uniqid()),
            'amount' => $subscription->amount,
            'payment_method' => 'wallet',
            'payment_status' => 'pending',
        ]);

        $transaction->update([
            'payment_status' => 'failed',
            'failed_at' => now(),
            'failure_reason' => $reason,
            'retry_count' => 1,
            'next_retry_at' => now()->addHours(24),
        ]);

        Log::warning('Subscription payment failed', [
            'subscription_id' => $subscription->id,
            'transaction_id' => $transaction->id,
            'reason' => $reason,
        ]);

        $this->notificationService->send(
            $subscription->user,
            'subscription_payment_failed',
            'Your subscription payment failed',
            [
                'subscription_id' => $subscription->id,
                'reason' => $reason,
                'retry_at' => $transaction->next_retry_at->toDateTimeString(),
            ]
        );
    }

    public function retryPayment(SubscriptionTransaction $transaction): bool
    {
        $subscription = $transaction->subscription;
        $user = $subscription->user;
        $retryCount = $transaction->retry_count + 1;

        try {
            return DB::transaction(function () use ($transaction, $subscription, $user, $retryCount) {
                if ($user->wallet->balance >= $transaction->amount) {
                    // Retry successful
                    $user->wallet->debit(
                        $transaction->amount,
                        'subscription_renewal_retry',
                        "Subscription renewal retry {$retryCount}"
                    );

                    $transaction->update([
                        'payment_status' => 'paid',
                        'paid_at' => now(),
                        'retry_count' => $retryCount,
                    ]);

                    $subscription->renew();

                    Log::info('Subscription payment retry successful', [
                        'transaction_id' => $transaction->id,
                        'retry_count' => $retryCount,
                    ]);

                    $this->notificationService->send(
                        $user,
                        'subscription_renewed',
                        'Your subscription payment has been processed successfully',
                        [
                            'subscription_id' => $subscription->id,
                            'amount' => $transaction->amount,
                        ]
                    );

                    return true;
                }

                // Retry failed - check if max retries reached
                if ($retryCount >= 3) {
                    // Suspend subscription
                    $subscription->update(['status' => 'suspended']);

                    $transaction->update([
                        'retry_count' => $retryCount,
                        'failure_reason' => 'Max retry attempts reached',
                    ]);

                    Log::warning('Subscription suspended - max retries', [
                        'subscription_id' => $subscription->id,
                        'transaction_id' => $transaction->id,
                    ]);

                    $this->notificationService->send(
                        $user,
                        'subscription_suspended',
                        'Your subscription has been suspended after multiple failed payment attempts',
                        [
                            'subscription_id' => $subscription->id,
                            'retry_count' => $retryCount,
                        ]
                    );
                } else {
                    // Schedule next retry
                    $transaction->update([
                        'retry_count' => $retryCount,
                        'next_retry_at' => now()->addHours(24),
                        'failure_reason' => "Insufficient balance - retry {$retryCount}/3",
                    ]);

                    Log::info('Subscription payment retry scheduled', [
                        'transaction_id' => $transaction->id,
                        'retry_count' => $retryCount,
                        'next_retry_at' => $transaction->next_retry_at,
                    ]);

                    $this->notificationService->send(
                        $user,
                        'subscription_payment_retry',
                        "We will retry your subscription payment in 24 hours (attempt {$retryCount}/3)",
                        [
                            'subscription_id' => $subscription->id,
                            'retry_count' => $retryCount,
                            'next_retry_at' => $transaction->next_retry_at->toDateTimeString(),
                        ]
                    );
                }

                return false;
            });
        } catch (\Exception $e) {
            Log::error('Subscription payment retry failed', [
                'transaction_id' => $transaction->id,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    public function cancelSubscription(Subscription $subscription, string $reason): void
    {
        $subscription->update([
            'auto_renew' => false,
            'cancelled_at' => now(),
            'cancellation_reason' => $reason,
        ]);

        Log::info('Subscription cancelled', [
            'subscription_id' => $subscription->id,
            'reason' => $reason,
        ]);

        $this->notificationService->send(
            $subscription->user,
            'subscription_cancelled',
            'Your subscription has been cancelled',
            [
                'subscription_id' => $subscription->id,
                'ends_at' => $subscription->ends_at->toDateString(),
                'reason' => $reason,
            ]
        );
    }

    public function upgradeSubscription(Subscription $subscription, string $newInterval): Subscription
    {
        return DB::transaction(function () use ($subscription, $newInterval) {
            $oldInterval = $subscription->interval;
            $oldAmount = $subscription->amount;

            // Calculate pro-rated refund
            $remainingDays = now()->diffInDays($subscription->ends_at);
            $totalDays = $this->getIntervalDays($oldInterval);
            $refundAmount = ($oldAmount / $totalDays) * $remainingDays;

            // Calculate new amount
            $newAmount = $this->getAmountForInterval($subscription->type, $newInterval);

            // Charge difference
            $chargeAmount = $newAmount - $refundAmount;

            $subscription->user->wallet->debit(
                $chargeAmount,
                'subscription_upgrade',
                "Upgrade from {$oldInterval} to {$newInterval}"
            );

            // Update subscription
            $subscription->update([
                'interval' => $newInterval,
                'amount' => $newAmount,
                'ends_at' => $this->calculateEndDate(now(), $newInterval),
            ]);

            Log::info('Subscription upgraded', [
                'subscription_id' => $subscription->id,
                'old_interval' => $oldInterval,
                'new_interval' => $newInterval,
                'charge_amount' => $chargeAmount,
            ]);

            $this->notificationService->send(
                $subscription->user,
                'subscription_upgraded',
                "Your subscription has been upgraded to {$newInterval}",
                [
                    'subscription_id' => $subscription->id,
                    'new_interval' => $newInterval,
                    'new_amount' => $newAmount,
                    'ends_at' => $subscription->ends_at->toDateString(),
                ]
            );

            return $subscription->fresh();
        });
    }

    public function downgradeSubscription(Subscription $subscription, string $newInterval): void
    {
        $subscription->update(['pending_interval' => $newInterval]);

        Log::info('Subscription downgrade scheduled', [
            'subscription_id' => $subscription->id,
            'current_interval' => $subscription->interval,
            'pending_interval' => $newInterval,
        ]);

        $this->notificationService->send(
            $subscription->user,
            'subscription_downgrade_scheduled',
            "Your subscription will be downgraded to {$newInterval} at the next renewal",
            [
                'subscription_id' => $subscription->id,
                'current_interval' => $subscription->interval,
                'new_interval' => $newInterval,
                'effective_date' => $subscription->ends_at->toDateString(),
            ]
        );
    }

    private function calculateEndDate(Carbon $startDate, string $interval): Carbon
    {
        return match ($interval) {
            'monthly' => $startDate->copy()->addMonth(),
            'yearly' => $startDate->copy()->addYear(),
            default => throw new \InvalidArgumentException("Invalid interval: {$interval}"),
        };
    }

    private function getIntervalDays(string $interval): int
    {
        return match ($interval) {
            'monthly' => 30,
            'yearly' => 365,
            default => 30,
        };
    }

    private function getAmountForInterval(string $type, string $interval): float
    {
        // This should be configured per subscription type
        // For now, using simple example rates
        $monthlyRates = [
            'vehicle' => 9500,
            'experience' => 29500,
            'sme_premium' => 6500,
            'social_premium' => 2500,
        ];

        $monthlyAmount = $monthlyRates[$type] ?? 0;

        return match ($interval) {
            'monthly' => $monthlyAmount,
            'yearly' => $monthlyAmount * 10, // 2 months free for yearly
            default => $monthlyAmount,
        };
    }
}
