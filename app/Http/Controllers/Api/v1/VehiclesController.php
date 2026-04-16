<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Models\VehicleListing;
use App\Models\VehicleBooking;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Carbon\Carbon;

class VehiclesController extends Controller
{
    public function index(Request $request)
    {
        $query = VehicleListing::query()
            ->where('status', 'active');

        // Search
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('year', $search)
                  ->orWhere('make', 'like', "%{$search}%")
                  ->orWhere('model', 'like', "%{$search}%");
            });
        }

        // Vehicle type
        if ($type = $request->input('vehicle_type')) {
            $query->where('vehicle_type', $type);
        }

        // Transmission
        if ($transmission = $request->input('transmission')) {
            $query->where('transmission', $transmission);
        }

        // Fuel type
        if ($fuel = $request->input('fuel_type')) {
            $query->where('fuel_type', $fuel);
        }

        // Price range
        if ($minPrice = $request->input('min_price')) {
            $query->where('price_per_day', '>=', $minPrice);
        }
        if ($maxPrice = $request->input('max_price')) {
            $query->where('price_per_day', '<=', $maxPrice);
        }

        // Year range
        if ($minYear = $request->input('min_year')) {
            $query->where('year', '>=', $minYear);
        }

        // Mileage
        if ($maxMileage = $request->input('max_mileage')) {
            $query->where('mileage_limit_km_per_day', '<=', $maxMileage);
        }

        // Location
        if (($lat = $request->input('lat')) && ($lng = $request->input('lng'))) {
            $radius = min((float) $request->input('radius', 10), 100);
            $query->whereRaw(
                "ST_DWithin(coordinates::geography, ST_MakePoint(?, ?)::geography, ?)",
                [$lng, $lat, $radius * 1000]
            );
        }

        // Sort
        $sort = $request->input('sort', 'newest');
        match($sort) {
            'price_asc' => $query->orderBy('price_per_day', 'asc'),
            'price_desc' => $query->orderBy('price_per_day', 'desc'),
            'year_desc' => $query->orderBy('year', 'desc'),
            'mileage_asc' => $query->orderBy('mileage_limit_km_per_day', 'asc'),
            default => $query->latest(),
        };

        $listings = $query->paginate(20);

        return response()->json($listings);
    }

    public function show(string $id)
    {
        $listing = VehicleListing::with([
            'owner.profile',
            'category',
            'location',
            'reviews.customer',
        ])->findOrFail($id);

        return response()->json($listing);
    }

    public function bookTestDrive(Request $request, string $id)
    {
        $listing = VehicleListing::findOrFail($id);
        $this->authorize('create', [VehicleBooking::class, $listing]);

        $validated = $request->validate([
            'test_drive_date' => 'required|date|after:today',
            'preferred_time' => 'required|string',
            'driver_license_number' => 'required|string',
            'message' => 'nullable|string|max:500',
        ]);

        $booking = VehicleBooking::create([
            'booking_number' => 'VEH-' . strtoupper(Str::random(10)),
            'vehicle_listing_id' => $listing->id,
            'customer_id' => $request->user()->id,
            'seller_id' => $listing->owner_id,
            'booking_type' => 'test_drive',
            'test_drive_date' => $validated['test_drive_date'],
            'preferred_time' => $validated['preferred_time'],
            'driver_license_number' => $validated['driver_license_number'],
            'message' => $validated['message'] ?? null,
            'status' => 'pending',
        ]);

        return response()->json($booking, 201);
    }

    public function makeOffer(Request $request, string $id)
    {
        $listing = VehicleListing::findOrFail($id);
        $this->authorize('create', [VehicleBooking::class, $listing]);

        $validated = $request->validate([
            'offer_price' => 'required|numeric|min:0',
            'deposit_amount' => 'required|numeric|min:0',
            'message' => 'nullable|string|max:1000',
        ]);

        // Deposit typically 10% of offer
        $minDeposit = $validated['offer_price'] * 0.10;
        if ($validated['deposit_amount'] < $minDeposit) {
            return response()->json([
                'message' => 'Deposit must be at least 10% of offer price',
            ], 400);
        }

        $booking = VehicleBooking::create([
            'booking_number' => 'VEH-' . strtoupper(Str::random(10)),
            'vehicle_listing_id' => $listing->id,
            'customer_id' => $request->user()->id,
            'seller_id' => $listing->owner_id,
            'booking_type' => 'purchase_offer',
            'offer_price' => $validated['offer_price'],
            'deposit_amount' => $validated['deposit_amount'],
            'message' => $validated['message'] ?? null,
            'status' => 'pending',
        ]);

        return response()->json($booking, 201);
    }

    public function myBookings(Request $request)
    {
        $bookings = VehicleBooking::where('customer_id', $request->user()->id)
            ->with(['vehicleListing', 'seller'])
            ->latest()
            ->paginate(20);

        return response()->json($bookings);
    }
}
