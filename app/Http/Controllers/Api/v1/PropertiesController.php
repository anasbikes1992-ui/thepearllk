<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Models\PropertyListing;
use App\Models\PropertyInquiry;
use App\Services\PropertyVerificationService;
use Illuminate\Http\Request;

class PropertiesController extends Controller
{
    public function __construct(
        private PropertyVerificationService $verificationService
    ) {}

    public function index(Request $request)
    {
        $query = PropertyListing::query()
            ->where('status', 'active');

        // Search
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                                $q->where('title', 'like', "%{$search}%")
                                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        // Property type
        if ($type = $request->input('type')) {
            $query->where('property_type', $type);
        }

        // Location filter using PostGIS
        if (($lat = $request->input('lat')) && ($lng = $request->input('lng'))) {
            $radius = min((float) $request->input('radius', 10), 100); // km, max 100
            $query->whereRaw(
                "ST_DWithin(coordinates::geography, ST_MakePoint(?, ?)::geography, ?)",
                [$lng, $lat, $radius * 1000]
            );
        }

        // Price range
        if ($minPrice = $request->input('min_price')) {
            $query->where('price', '>=', $minPrice);
        }
        if ($maxPrice = $request->input('max_price')) {
            $query->where('price', '<=', $maxPrice);
        }

        // Bedrooms
        if ($bedrooms = $request->input('bedrooms')) {
            $query->where('bedrooms', '>=', $bedrooms);
        }

        // Land size
        if ($minLand = $request->input('min_land_size')) {
            $query->where('land_size', '>=', $minLand);
        }

        // Verified only
        if ($request->input('verified_only')) {
            $query->whereNotNull('verified_at');
        }

        // Sort
        $sort = $request->input('sort', 'newest');
        match($sort) {
            'price_asc' => $query->orderBy('price', 'asc'),
            'price_desc' => $query->orderBy('price', 'desc'),
            default => $query->latest(),
        };

        $listings = $query->paginate(20);

        return response()->json($listings);
    }

    public function show(string $id)
    {
        $listing = PropertyListing::with([
            'owner',
            'location',
            'documents',
            'brokerAuthorizations',
        ])->findOrFail($id);

        return response()->json($listing);
    }

    public function sendInquiry(Request $request, string $id)
    {
        $listing = PropertyListing::findOrFail($id);

        $validated = $request->validate([
            'message' => 'required|string|max:2000',
            'viewing_preferences' => 'nullable|string',
            'financing_status' => 'nullable|in:pre_approved,pending,cash_buyer,exploring',
        ]);

        $inquiry = PropertyInquiry::create([
            'property_listing_id' => $listing->id,
            'buyer_id' => $request->user()->id,
            'owner_id' => $listing->owner_id,
            'message' => $validated['message'],
            'viewing_preferences' => $validated['viewing_preferences'] ?? null,
            'financing_status' => $validated['financing_status'] ?? null,
            'status' => 'pending',
        ]);

        return response()->json($inquiry, 201);
    }

    public function myInquiries(Request $request)
    {
        $inquiries = PropertyInquiry::where('buyer_id', $request->user()->id)
            ->with(['propertyListing', 'owner'])
            ->latest()
            ->paginate(20);

        return response()->json($inquiries);
    }
}
