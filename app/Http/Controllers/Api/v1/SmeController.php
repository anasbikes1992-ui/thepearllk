<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Models\SmeListing;
use App\Models\SmeProduct;
use Illuminate\Http\Request;

class SmeController extends Controller
{
    public function index(Request $request)
    {
        $query = SmeListing::query()
            ->where('status', 'active');

        // Search
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                                $q->where('business_name', 'like', "%{$search}%")
                                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        // Category
        if ($category = $request->input('category')) {
            $query->where('category_id', $category);
        }

        // Location
        if (($lat = $request->input('lat')) && ($lng = $request->input('lng'))) {
            $radius = $request->input('radius', 10);
            $query->whereRaw(
                "ST_DWithin(coordinates::geography, ST_MakePoint(?, ?)::geography, ?)",
                [$lng, $lat, $radius * 1000]
            );
        }

        // Premium only
        if ($request->input('premium_only')) {
            $query->where('is_premium', true);
        }

        // Sort
        $sort = $request->input('sort', 'newest');
        match($sort) {
            'rating' => $query->orderBy('rating_average', 'desc'),
            'popular' => $query->orderBy('views_count', 'desc'),
            default => $query->latest(),
        };

        $listings = $query->paginate(20);

        return response()->json($listings);
    }

    public function show(string $id)
    {
        $listing = SmeListing::with([
            'owner.profile',
            'category',
            'location',
            'operatingHours',
            'products' => function ($q) {
                $q->where('is_active', true);
            },
            'reviews.customer',
        ])->findOrFail($id);

        // Increment views
        $listing->increment('views_count');

        return response()->json($listing);
    }

    public function products(string $id)
    {
        $listing = SmeListing::findOrFail($id);

        // Products only available for premium SMEs
        if (!$listing->is_premium) {
            return response()->json([
                'message' => 'Products are only available for premium businesses',
                'upgrade_required' => true,
            ], 403);
        }

        $products = $listing->products()
            ->where('is_active', true)
            ->with('category')
            ->paginate(20);

        return response()->json($products);
    }

    public function contactBusiness(Request $request, string $id)
    {
        $listing = SmeListing::findOrFail($id);

        $validated = $request->validate([
            'subject' => 'required|string|max:200',
            'message' => 'required|string|max:2000',
            'contact_method' => 'required|in:email,phone,whatsapp',
        ]);

        // Log inquiry
        $listing->inquiries()->create([
            'customer_id' => $request->user()->id,
            'subject' => $validated['subject'],
            'message' => $validated['message'],
            'contact_method' => $validated['contact_method'],
            'status' => 'pending',
        ]);

        return response()->json(['message' => 'Inquiry sent successfully'], 201);
    }
}
