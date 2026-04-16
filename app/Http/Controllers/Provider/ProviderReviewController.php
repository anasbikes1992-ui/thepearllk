<?php

namespace App\Http\Controllers\Provider;

use App\Http\Controllers\Controller;
use App\Models\Listing;
use App\Models\Review;
use Illuminate\Http\Request;

class ProviderReviewController extends Controller
{
    /**
     * Get all reviews for provider's listings
     */
    public function index(Request $request)
    {
        $listingIds = Listing::where('user_id', $request->user()->id)->pluck('id');

        $query = Review::whereIn('listing_id', $listingIds)
            ->with(['user', 'listing', 'booking']);

        // Filter by rating
        if ($request->has('rating')) {
            $query->where('rating', $request->rating);
        }

        // Filter by listing
        if ($request->has('listing_id')) {
            $query->where('listing_id', $request->listing_id);
        }

        // Search
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('comment', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($uq) use ($search) {
                        $uq->where('name', 'like', "%{$search}%");
                    });
            });
        }

        // Filter by response status
        if ($request->has('responded')) {
            if ($request->responded === 'true' || $request->responded === '1') {
                $query->whereNotNull('response');
            } else {
                $query->whereNull('response');
            }
        }

        $reviews = $query->orderBy('created_at', 'desc')
            ->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $reviews,
            'stats' => [
                'total' => Review::whereIn('listing_id', $listingIds)->count(),
                'average_rating' => round(Review::whereIn('listing_id', $listingIds)->avg('rating'), 2),
                'responded' => Review::whereIn('listing_id', $listingIds)->whereNotNull('response')->count(),
                'pending_response' => Review::whereIn('listing_id', $listingIds)->whereNull('response')->count(),
                'rating_distribution' => [
                    5 => Review::whereIn('listing_id', $listingIds)->where('rating', 5)->count(),
                    4 => Review::whereIn('listing_id', $listingIds)->where('rating', 4)->count(),
                    3 => Review::whereIn('listing_id', $listingIds)->where('rating', 3)->count(),
                    2 => Review::whereIn('listing_id', $listingIds)->where('rating', 2)->count(),
                    1 => Review::whereIn('listing_id', $listingIds)->where('rating', 1)->count(),
                ],
            ],
        ]);
    }

    /**
     * Get single review
     */
    public function show($id)
    {
        $listingIds = Listing::where('user_id', auth()->id())->pluck('id');

        $review = Review::whereIn('listing_id', $listingIds)
            ->where('id', $id)
            ->with(['user', 'listing', 'booking'])
            ->firstOrFail();

        return response()->json([
            'success' => true,
            'data' => $review,
        ]);
    }

    /**
     * Respond to review
     */
    public function respond(Request $request, $id)
    {
        $validated = $request->validate([
            'response' => 'required|string|max:500',
        ]);

        $listingIds = Listing::where('user_id', auth()->id())->pluck('id');

        $review = Review::whereIn('listing_id', $listingIds)
            ->where('id', $id)
            ->firstOrFail();

        if ($review->response) {
            return response()->json([
                'success' => false,
                'message' => 'Review already has a response. Use update endpoint to modify.',
            ], 400);
        }

        $review->update([
            'response' => $validated['response'],
            'responded_at' => now(),
        ]);

        // Notify customer
        $review->user->notify(new \App\Notifications\ReviewResponseAdded($review));

        return response()->json([
            'success' => true,
            'message' => 'Response added successfully',
            'data' => $review->fresh(['user', 'listing']),
        ]);
    }

    /**
     * Update review response
     */
    public function updateResponse(Request $request, $id)
    {
        $validated = $request->validate([
            'response' => 'required|string|max:500',
        ]);

        $listingIds = Listing::where('user_id', auth()->id())->pluck('id');

        $review = Review::whereIn('listing_id', $listingIds)
            ->where('id', $id)
            ->whereNotNull('response')
            ->firstOrFail();

        $review->update([
            'response' => $validated['response'],
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Response updated successfully',
            'data' => $review->fresh(['user', 'listing']),
        ]);
    }

    /**
     * Delete review response
     */
    public function deleteResponse($id)
    {
        $listingIds = Listing::where('user_id', auth()->id())->pluck('id');

        $review = Review::whereIn('listing_id', $listingIds)
            ->where('id', $id)
            ->whereNotNull('response')
            ->firstOrFail();

        $review->update([
            'response' => null,
            'responded_at' => null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Response deleted successfully',
        ]);
    }

    /**
     * Get review statistics
     */
    public function statistics(Request $request)
    {
        $listingIds = Listing::where('user_id', $request->user()->id)->pluck('id');

        $stats = [
            'overall' => [
                'total_reviews' => Review::whereIn('listing_id', $listingIds)->count(),
                'average_rating' => round(Review::whereIn('listing_id', $listingIds)->avg('rating'), 2),
                'response_rate' => $this->calculateResponseRate($listingIds),
            ],
            'rating_distribution' => [
                5 => Review::whereIn('listing_id', $listingIds)->where('rating', 5)->count(),
                4 => Review::whereIn('listing_id', $listingIds)->where('rating', 4)->count(),
                3 => Review::whereIn('listing_id', $listingIds)->where('rating', 3)->count(),
                2 => Review::whereIn('listing_id', $listingIds)->where('rating', 2)->count(),
                1 => Review::whereIn('listing_id', $listingIds)->where('rating', 1)->count(),
            ],
            'recent_trend' => $this->getRecentTrend($listingIds),
            'by_listing' => $this->getReviewsByListing($request->user()->id),
        ];

        return response()->json([
            'success' => true,
            'data' => $stats,
        ]);
    }

    /**
     * Calculate response rate
     */
    private function calculateResponseRate($listingIds)
    {
        $total = Review::whereIn('listing_id', $listingIds)->count();
        $responded = Review::whereIn('listing_id', $listingIds)->whereNotNull('response')->count();

        return $total > 0 ? round(($responded / $total) * 100, 2) : 0;
    }

    /**
     * Get recent trend (last 6 months)
     */
    private function getRecentTrend($listingIds)
    {
        $trend = [];

        for ($i = 5; $i >= 0; $i--) {
            $date = now()->subMonths($i);
            $count = Review::whereIn('listing_id', $listingIds)
                ->whereMonth('created_at', $date->month)
                ->whereYear('created_at', $date->year)
                ->count();
            $avgRating = Review::whereIn('listing_id', $listingIds)
                ->whereMonth('created_at', $date->month)
                ->whereYear('created_at', $date->year)
                ->avg('rating');

            $trend[] = [
                'month' => $date->format('M Y'),
                'count' => $count,
                'average_rating' => round($avgRating ?? 0, 2),
            ];
        }

        return $trend;
    }

    /**
     * Get reviews grouped by listing
     */
    private function getReviewsByListing($userId)
    {
        return Listing::where('user_id', $userId)
            ->select('id', 'title')
            ->withCount('reviews')
            ->withAvg('reviews as average_rating', 'rating')
            ->having('reviews_count', '>', 0)
            ->orderBy('reviews_count', 'desc')
            ->limit(10)
            ->get()
            ->map(function ($listing) {
                $listing->average_rating = round($listing->average_rating ?? 0, 2);
                return $listing;
            });
    }
}
