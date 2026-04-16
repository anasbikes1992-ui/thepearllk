<?php

namespace App\Services;

use App\Models\TaxiDriver;
use App\Models\TaxiRideRequest;
use App\Models\TaxiSurgeZone;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TaxiMatchingService
{
    private const BASE_RATE = 300; // LKR
    private const DISTANCE_RATE = 100; // LKR per km
    private const TIME_RATE = 50; // LKR per minute
    private const SEARCH_RADIUS_KM = 5;

    public function __construct(
        private NotificationService $notificationService
    ) {}

    public function findNearbyDrivers(float $pickupLat, float $pickupLng, float $radiusKm = self::SEARCH_RADIUS_KM): Collection
    {
        // PostGIS query for drivers within radius
        return TaxiDriver::query()
            ->where('status', 'active')
            ->where('is_online', true)
            ->whereRaw(
                "ST_DWithin(location::geography, ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography, ?)::integer = 1",
                [$pickupLng, $pickupLat, $radiusKm * 1000]
            )
            ->selectRaw(
                "*, ST_Distance(location::geography, ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography) as distance_meters",
                [$pickupLng, $pickupLat]
            )
            ->orderBy('distance_meters')
            ->get();
    }

    public function checkSurgeZone(float $lat, float $lng): ?TaxiSurgeZone
    {
        $surgeZones = TaxiSurgeZone::query()
            ->where('is_active', true)
            ->get();

        foreach ($surgeZones as $zone) {
            if ($zone->containsPoint($lat, $lng)) {
                return $zone;
            }
        }

        return null;
    }

    public function calculateFare(
        float $pickupLat,
        float $pickupLng,
        float $dropoffLat,
        float $dropoffLng,
        ?float $surgeMultiplier = null
    ): array {
        // Calculate straight-line distance (Haversine formula)
        $distance = $this->calculateDistance($pickupLat, $pickupLng, $dropoffLat, $dropoffLng);

        // Estimate time based on distance (rough estimate: 30 km/h average)
        $estimatedMinutes = ($distance / 30) * 60;

        // Calculate base fare
        $baseFare = self::BASE_RATE;
        $distanceFare = $distance * self::DISTANCE_RATE;
        $timeFare = $estimatedMinutes * self::TIME_RATE;

        $subtotal = $baseFare + $distanceFare + $timeFare;

        // Apply surge multiplier if in surge zone
        $surgeFare = 0;
        if ($surgeMultiplier && $surgeMultiplier > 1.0) {
            $surgeFare = $subtotal * ($surgeMultiplier - 1.0);
        }

        $total = $subtotal + $surgeFare;

        // Round to nearest 10 LKR
        $total = round($total / 10) * 10;

        return [
            'base_fare' => $baseFare,
            'distance_km' => round($distance, 2),
            'distance_fare' => round($distanceFare, 2),
            'estimated_minutes' => round($estimatedMinutes),
            'time_fare' => round($timeFare, 2),
            'subtotal' => round($subtotal, 2),
            'surge_multiplier' => $surgeMultiplier ?? 1.0,
            'surge_fare' => round($surgeFare, 2),
            'total' => $total,
        ];
    }

    public function assignDriver(TaxiRideRequest $rideRequest): ?TaxiDriver
    {
        $drivers = $this->findNearbyDrivers(
            $rideRequest->pickup_latitude,
            $rideRequest->pickup_longitude
        );

        if ($drivers->isEmpty()) {
            Log::warning('No drivers available', [
                'ride_request_id' => $rideRequest->id,
            ]);

            return null;
        }

        // Score drivers based on distance, rating, and acceptance rate
        $scoredDrivers = $drivers->map(function ($driver) {
            $distanceKm = $driver->distance_meters / 1000;

            // Score: closer is better (max 5 points), higher rating (max 5 points), higher acceptance (max 3 points)
            $distanceScore = max(0, (5 - $distanceKm)) * 0.4;
            $ratingScore = $driver->rating * 0.3;
            $acceptanceScore = $driver->acceptance_rate * 0.3;

            $driver->priority_score = $distanceScore + $ratingScore + $acceptanceScore;

            return $driver;
        })->sortByDesc('priority_score');

        // Send request to top 3 drivers simultaneously
        $topDrivers = $scoredDrivers->take(3);

        foreach ($topDrivers as $driver) {
            $this->notificationService->sendPush(
                $driver->user,
                'New Ride Request',
                "Pickup at {$rideRequest->pickup_address}",
                [
                    'type' => 'ride_request',
                    'ride_request_id' => $rideRequest->id,
                    'pickup_address' => $rideRequest->pickup_address,
                    'dropoff_address' => $rideRequest->dropoff_address,
                    'estimated_fare' => $rideRequest->estimated_fare,
                ]
            );
        }

        Log::info('Ride request dispatched', [
            'ride_request_id' => $rideRequest->id,
            'drivers_notified' => $topDrivers->count(),
        ]);

        // Return highest priority driver (first to accept will get the ride)
        return $topDrivers->first();
    }

    public function estimateETA(
        float $driverLat,
        float $driverLng,
        float $pickupLat,
        float $pickupLng
    ): int {
        try {
            // Use OSRM for road network routing
            $response = Http::get('http://router.project-osrm.org/route/v1/driving/' . implode(',', [
                $driverLng, $driverLat,
                $pickupLng, $pickupLat,
            ]), [
                'overview' => 'false',
            ]);

            if ($response->successful()) {
                $data = $response->json();
                $durationSeconds = $data['routes'][0]['duration'] ?? 0;

                return (int) ceil($durationSeconds / 60); // Convert to minutes
            }
        } catch (\Exception $e) {
            Log::error('OSRM API failed', ['error' => $e->getMessage()]);
        }

        // Fallback to straight-line distance estimate
        $distance = $this->calculateDistance($driverLat, $driverLng, $pickupLat, $pickupLng);

        // Assume 30 km/h average speed
        return (int) ceil(($distance / 30) * 60);
    }

    private function calculateDistance(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        // Haversine formula
        $earthRadius = 6371; // km

        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) * sin($dLat / 2) +
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
             sin($dLng / 2) * sin($dLng / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $earthRadius * $c;
    }
}
