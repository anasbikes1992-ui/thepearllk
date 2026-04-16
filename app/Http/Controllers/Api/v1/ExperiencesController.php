<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Models\ExperienceListing;
use App\Models\ExperienceBooking;
use App\Services\ExperiencesService;
use Illuminate\Http\Request;

class ExperiencesController extends Controller
{
    public function __construct(
        private ExperiencesService $experiencesService
    ) {}

    public function index(Request $request)
    {
        $query = ExperienceListing::query()
            ->where('status', 'active');

        // Search
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                                $q->where('title', 'like', "%{$search}%")
                                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        // Category
        if ($category = $request->input('category')) {
            $query->where('category_id', $category);
        }

        // Duration
        if ($minDuration = $request->input('min_duration')) {
            $query->where('duration_hours', '>=', $minDuration);
        }

        // Price range
        if ($minPrice = $request->input('min_price')) {
            $query->where('price_per_person', '>=', $minPrice);
        }
        if ($maxPrice = $request->input('max_price')) {
            $query->where('price_per_person', '<=', $maxPrice);
        }

        // Location
        if (($lat = $request->input('lat')) && ($lng = $request->input('lng'))) {
            $radius = $request->input('radius', 10);
            $query->whereRaw(
                "ST_DWithin(meeting_point::geography, ST_MakePoint(?, ?)::geography, ?)",
                [$lng, $lat, $radius * 1000]
            );
        }

        // Languages
        if ($languages = $request->input('languages')) {
            $query->whereJsonContains('languages', $languages);
        }

        // Group size
        if ($groupSize = $request->input('group_size')) {
            $query->where('max_participants', '>=', $groupSize);
        }

        // Sort
        $sort = $request->input('sort', 'popular');
        match($sort) {
            'price_asc' => $query->orderBy('price_per_person', 'asc'),
            'price_desc' => $query->orderBy('price_per_person', 'desc'),
            'rating' => $query->orderBy('rating_average', 'desc'),
            'popular' => $query->orderBy('reviews_count', 'desc'),
            default => $query->latest(),
        };

        $listings = $query->paginate(20);

        return response()->json($listings);
    }

    public function show(string $id)
    {
        $listing = ExperienceListing::with([
            'provider.user.profile',
            'category',
            'location',
            'availability',
            'reviews.customer',
        ])->findOrFail($id);

        return response()->json($listing);
    }

    public function book(Request $request, string $id)
    {
        $listing = ExperienceListing::findOrFail($id);

        $validated = $request->validate([
            'booking_date' => 'required|date|after:today',
            'start_time' => 'nullable|date_format:H:i',
            'participants' => 'required|integer|min:1|max:' . $listing->max_group_size,
            'participant_details' => 'nullable|array',
            'special_requests' => 'nullable|string|max:1000',
        ]);

        $booking = $this->experiencesService->createBooking(
            $request->user(),
            $listing,
            $validated
        );

        return response()->json($booking, 201);
    }

    public function myBookings(Request $request)
    {
        $bookings = ExperienceBooking::where('customer_id', $request->user()->id)
            ->with(['experienceListing', 'provider'])
            ->latest()
            ->paginate(20);

        return response()->json($bookings);
    }
}
