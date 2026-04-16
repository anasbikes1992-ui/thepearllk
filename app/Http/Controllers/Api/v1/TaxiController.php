<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Models\TaxiRide;
use App\Models\TaxiDriver;
use App\Services\TaxiMatchingService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class TaxiController extends Controller
{
    public function __construct(
        private TaxiMatchingService $matchingService
    ) {}

    public function requestRide(Request $request)
    {
        $validated = $request->validate([
            'pickup_lat' => 'required|numeric',
            'pickup_lng' => 'required|numeric',
            'pickup_address' => 'required|string',
            'dropoff_lat' => 'required|numeric',
            'dropoff_lng' => 'required|numeric',
            'dropoff_address' => 'required|string',
            'vehicle_type' => 'required|in:auto,car,van,tuk',
            'passengers' => 'required|integer|min:1|max:8',
            'payment_method' => 'required|in:cash,card,wallet',
            'special_requests' => 'nullable|string|max:500',
        ]);

        // Find nearest available driver
        $driver = $this->matchingService->findNearestDriver(
            $validated['pickup_lat'],
            $validated['pickup_lng'],
            $validated['vehicle_type']
        );

        if (!$driver) {
            return response()->json([
                'message' => 'No drivers available nearby',
            ], 404);
        }

        // Calculate fare with surge pricing
        $fareEstimate = $this->matchingService->calculateFare(
            $validated['pickup_lat'],
            $validated['pickup_lng'],
            $validated['dropoff_lat'],
            $validated['dropoff_lng'],
            $validated['vehicle_type']
        );

        $ride = TaxiRide::create([
            'ride_number' => 'RIDE-' . strtoupper(Str::random(8)),
            'customer_id' => $request->user()->id,
            'driver_id' => $driver->id,
            'pickup_location' => \DB::raw("ST_MakePoint(?, ?)", [$validated['pickup_lng'], $validated['pickup_lat']]),
            'pickup_address' => $validated['pickup_address'],
            'dropoff_location' => \DB::raw("ST_MakePoint(?, ?)", [$validated['dropoff_lng'], $validated['dropoff_lat']]),
            'dropoff_address' => $validated['dropoff_address'],
            'vehicle_type' => $validated['vehicle_type'],
            'passengers' => $validated['passengers'],
            'payment_method' => $validated['payment_method'],
            'base_fare' => $fareEstimate['base_fare'],
            'distance_km' => $fareEstimate['distance_km'],
            'surge_multiplier' => $fareEstimate['surge_multiplier'],
            'estimated_fare' => $fareEstimate['estimated_fare'],
            'special_requests' => $validated['special_requests'] ?? null,
            'status' => 'requested',
        ]);

        return response()->json($ride->fresh()->load('driver.user'), 201);
    }

    public function showRide(string $id)
    {
        $ride = TaxiRide::with(['customer', 'driver.user', 'trackingPoints'])
            ->findOrFail($id);

        $this->authorize('view', $ride);

        return response()->json($ride);
    }

    public function cancelRide(Request $request, string $id)
    {
        $ride = TaxiRide::findOrFail($id);
        $this->authorize('cancel', $ride);

        $validated = $request->validate([
            'reason' => 'required|string|max:500',
        ]);

        $ride->update([
            'status' => 'cancelled',
            'cancelled_at' => now(),
            'cancelled_by' => $request->user()->id,
            'cancellation_reason' => $validated['reason'],
        ]);

        return response()->json(['message' => 'Ride cancelled']);
    }

    public function myRides(Request $request)
    {
        $rides = TaxiRide::where('customer_id', $request->user()->id)
            ->with(['driver.user'])
            ->latest()
            ->paginate(20);

        return response()->json($rides);
    }

    public function rateRide(Request $request, string $id)
    {
        $ride = TaxiRide::findOrFail($id);
        $this->authorize('rate', $ride);

        $validated = $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:500',
        ]);

        $ride->review()->create([
            'reviewer_id' => $request->user()->id,
            'reviewee_id' => $ride->driver->user_id,
            'reviewable_type' => TaxiRide::class,
            'reviewable_id' => $ride->id,
            'rating' => $validated['rating'],
            'comment' => $validated['comment'] ?? null,
        ]);

        return response()->json(['message' => 'Rating submitted']);
    }
}
