<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Models\Review;
use Illuminate\Http\Request;

class ReviewsController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'reviewable_type' => 'required|in:App\\Models\\StaysBooking,App\\Models\\VehicleListing,App\\Models\\EventListing,App\\Models\\ExperienceListing,App\\Models\\TaxiRide,App\\Models\\SmeListing',
            'reviewable_id' => 'required|uuid',
            'reviewee_id' => 'required|exists:users,id',
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:1000',
        ]);

        // Check if already reviewed
        $existing = Review::where('reviewer_id', $request->user()->id)
            ->where('reviewable_type', $validated['reviewable_type'])
            ->where('reviewable_id', $validated['reviewable_id'])
            ->first();

        if ($existing) {
            return response()->json([
                'message' => 'You have already reviewed this item',
            ], 400);
        }

        $review = Review::create([
            'reviewer_id' => $request->user()->id,
            'reviewee_id' => $validated['reviewee_id'],
            'reviewable_type' => $validated['reviewable_type'],
            'reviewable_id' => $validated['reviewable_id'],
            'rating' => $validated['rating'],
            'comment' => $validated['comment'] ?? null,
        ]);

        return response()->json($review->load('reviewer.profile'), 201);
    }

    public function myReviews(Request $request)
    {
        $reviews = Review::where('reviewer_id', $request->user()->id)
            ->with(['reviewable', 'reviewee.profile'])
            ->latest()
            ->paginate(20);

        return response()->json($reviews);
    }
}
