<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Services\SubscriptionService;
use Illuminate\Http\Request;

class SubscriptionsController extends Controller
{
    public function __construct(
        private SubscriptionService $subscriptionService
    ) {}

    public function index(Request $request)
    {
        $subscriptions = $request->user()->subscriptions()
            ->with('plan')
            ->latest()
            ->paginate(20);

        return response()->json($subscriptions);
    }

    public function subscribe(Request $request)
    {
        $validated = $request->validate([
            'subscribable_type' => 'required|in:vehicle,experience,sme_premium,social_premium',
            'subscribable_id' => 'nullable|uuid',
            'plan_name' => 'required|string',
            'payment_method' => 'required|in:card,wallet',
        ]);

        // Map subscription types to monthly rates
        $monthlyRates = [
            'vehicle' => config('business.vehicle_monthly_fee', 9500),
            'experience' => config('business.experience_monthly_fee', 29500),
            'sme_premium' => config('business.sme_premium_fee', 6500),
            'social_premium' => config('business.social_premium_fee', 3300),
        ];

        $monthlyRate = $monthlyRates[$validated['subscribable_type']];

        $subscription = $this->subscriptionService->create(
            $request->user(),
            $validated['subscribable_type'],
            $validated['subscribable_id'],
            [
                'plan_name' => $validated['plan_name'],
                'billing_cycle' => 'monthly',
                'monthly_rate' => $monthlyRate,
                'payment_method' => $validated['payment_method'],
            ]
        );

        return response()->json($subscription, 201);
    }

    public function cancel(Request $request, string $id)
    {
        $subscription = $request->user()->subscriptions()->findOrFail($id);

        $validated = $request->validate([
            'reason' => 'nullable|string|max:500',
        ]);

        $this->subscriptionService->cancel(
            $subscription,
            $validated['reason'] ?? null
        );

        return response()->json(['message' => 'Subscription cancelled']);
    }

    public function renew(Request $request, string $id)
    {
        $subscription = $request->user()->subscriptions()->findOrFail($id);

        $this->subscriptionService->renew($subscription);

        return response()->json(['message' => 'Subscription renewed']);
    }
}
