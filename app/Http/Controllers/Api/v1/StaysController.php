<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Models\StaysListing;
use App\Models\StaysBooking;
use App\Services\StaysBookingService;
use Illuminate\Http\Request;

class StaysController extends Controller
{
    public function __construct(
        private StaysBookingService $bookingService
    ) {}

    public function index(Request $request)
    {
        $query = StaysListing::query()
            ->where('status', 'active');

        // Search
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                                $q->where('title', 'like', "%{$search}%")
                                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        // Location filter using PostGIS
        if (($lat = $request->input('lat')) && ($lng = $request->input('lng'))) {
            $radius = $request->input('radius', 10); // km
            $query->whereRaw(
                "ST_DWithin(coordinates::geography, ST_MakePoint(?, ?)::geography, ?)",
                [$lng, $lat, $radius * 1000]
            );
        }

        // Price range
        if ($minPrice = $request->input('min_price')) {
            $query->where('price_per_night', '>=', $minPrice);
        }
        if ($maxPrice = $request->input('max_price')) {
            $query->where('price_per_night', '<=', $maxPrice);
        }

        // Guests
        if ($guests = $request->input('guests')) {
            $query->where('max_guests', '>=', $guests);
        }

        // Categories
        if ($categories = $request->input('categories')) {
            $query->whereIn('category_id', $categories);
        }

        // Amenities
        if ($amenities = $request->input('amenities')) {
            $query->whereJsonContains('amenities', $amenities);
        }

        // Sort
        $sort = $request->input('sort', 'newest');
        match($sort) {
            'price_asc' => $query->orderBy('price_per_night', 'asc'),
            'price_desc' => $query->orderBy('price_per_night', 'desc'),
            'rating' => $query->orderBy('rating_average', 'desc'),
            default => $query->latest(),
        };

        $listings = $query->paginate(20);

        return response()->json($listings);
    }

    public function show(string $id)
    {
        $listing = StaysListing::with([
            'user.profile',
            'category',
            'location',
            'reviews.customer',
        ])->findOrFail($id);

        return response()->json($listing);
    }

    public function book(Request $request, string $id)
    {
        $listing = StaysListing::findOrFail($id);

        $validated = $request->validate([
            'check_in' => 'required|date|after:today',
            'check_out' => 'required|date|after:check_in',
            'guests' => 'required|integer|min:1|max:' . $listing->max_guests,
            'airport_transfer' => 'boolean',
            'special_requests' => 'nullable|string|max:1000',
        ]);

        $booking = $this->bookingService->createBooking(
            $request->user(),
            $listing,
            $validated
        );

        return response()->json($booking, 201);
    }

    public function myBookings(Request $request)
    {
        $bookings = StaysBooking::where('customer_id', $request->user()->id)
            ->with(['listing', 'provider'])
            ->latest()
            ->paginate(20);

        return response()->json($bookings);
    }
}
