<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Review;
use Illuminate\Http\Request;

class AdminReviewsController extends Controller
{
    /**
     * Get all reviews with filters
     */
    public function index(Request $request)
    {
        $query = Review::with(['user', 'listing', 'booking']);

        // Filter by rating
        if ($request->has('rating')) {
            $query->where('rating', $request->rating);
        }

        // Filter by status (flagged, etc.)
        if ($request->has('flagged')) {
            if ($request->flagged === 'true' || $request->flagged === '1') {
                $query->where('is_flagged', true);
            }
        }

        // Search
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('comment', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($uq) use ($search) {
                        $uq->where('name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('listing', function ($lq) use ($search) {
                        $lq->where('title', 'like', "%{$search}%");
                    });
            });
        }

        // Sort
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);

        $reviews = $query->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $reviews,
            'stats' => [
                'total' => Review::count(),
                'flagged' => Review::where('is_flagged', true)->count(),
                'average_rating' => round(Review::avg('rating'), 2),
                'rating_distribution' => [
                    5 => Review::where('rating', 5)->count(),
                    4 => Review::where('rating', 4)->count(),
                    3 => Review::where('rating', 3)->count(),
                    2 => Review::where('rating', 2)->count(),
                    1 => Review::where('rating', 1)->count(),
                ],
            ],
        ]);
    }

    /**
     * Get single review
     */
    public function show($id)
    {
        $review = Review::with(['user', 'listing', 'booking'])->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $review,
        ]);
    }

    /**
     * Flag review
     */
    public function flag(Request $request, $id)
    {
        $validated = $request->validate([
            'reason' => 'required|string|max:500',
        ]);

        $review = Review::findOrFail($id);

        $review->update([
            'is_flagged' => true,
            'flag_reason' => $validated['reason'],
            'flagged_at' => now(),
            'flagged_by' => auth()->id(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Review flagged successfully',
            'data' => $review,
        ]);
    }

    /**
     * Unflag review
     */
    public function unflag($id)
    {
        $review = Review::findOrFail($id);

        $review->update([
            'is_flagged' => false,
            'flag_reason' => null,
            'flagged_at' => null,
            'flagged_by' => null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Review unflagged successfully',
            'data' => $review,
        ]);
    }

    /**
     * Delete review
     */
    public function destroy(Request $request, $id)
    {
        $validated = $request->validate([
            'reason' => 'required|string|max:500',
        ]);

        $review = Review::findOrFail($id);

        // Store deletion info before deleting
        $userId = $review->user_id;
        $listingId = $review->listing_id;

        $review->update([
            'deletion_reason' => $validated['reason'],
            'deleted_by' => auth()->id(),
        ]);

        $review->delete();

        // Notify user
        $review->user->notify(new \App\Notifications\ReviewDeleted($validated['reason']));

        return response()->json([
            'success' => true,
            'message' => 'Review deleted successfully',
        ]);
    }

    /**
     * Get flagged reviews
     */
    public function flagged(Request $request)
    {
        $reviews = Review::where('is_flagged', true)
            ->with(['user', 'listing', 'booking'])
            ->orderBy('flagged_at', 'desc')
            ->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $reviews,
        ]);
    }

    /**
     * Get review statistics
     */
    public function statistics(Request $request)
    {
        $stats = [
            'overview' => [
                'total_reviews' => Review::count(),
                'average_rating' => round(Review::avg('rating'), 2),
                'flagged_count' => Review::where('is_flagged', true)->count(),
                'with_response' => Review::whereNotNull('response')->count(),
            ],
            'rating_distribution' => [
                5 => Review::where('rating', 5)->count(),
                4 => Review::where('rating', 4)->count(),
                3 => Review::where('rating', 3)->count(),
                2 => Review::where('rating', 2)->count(),
                1 => Review::where('rating', 1)->count(),
            ],
            'trend' => $this->getReviewTrend(),
        ];

        return response()->json([
            'success' => true,
            'data' => $stats,
        ]);
    }

    /**
     * Get review trend (last 12 months)
     */
    private function getReviewTrend()
    {
        $trend = [];

        for ($i = 11; $i >= 0; $i--) {
            $date = now()->subMonths($i);
            $count = Review::whereMonth('created_at', $date->month)
                ->whereYear('created_at', $date->year)
                ->count();
            $avgRating = Review::whereMonth('created_at', $date->month)
                ->whereYear('created_at', $date->year)
                ->avg('rating');

            $trend[] = [
                'month' => $date->format('Y-m'),
                'label' => $date->format('M Y'),
                'count' => $count,
                'average_rating' => round($avgRating ?? 0, 2),
            ];
        }

        return $trend;
    }
}
