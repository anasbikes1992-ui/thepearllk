<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Listing;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminListingsController extends Controller
{
    /**
     * Get all listings with filters
     */
    public function index(Request $request)
    {
        $query = Listing::with(['user', 'category', 'vertical', 'media']);

        // Filter by status
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        // Filter by vertical
        if ($request->has('vertical_id')) {
            $query->where('vertical_id', $request->vertical_id);
        }

        // Filter by category
        if ($request->has('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        // Search
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($uq) use ($search) {
                        $uq->where('name', 'like', "%{$search}%");
                    });
            });
        }

        // Sort
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);

        $listings = $query->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $listings,
            'stats' => [
                'total' => Listing::count(),
                'pending' => Listing::where('status', 'pending')->count(),
                'active' => Listing::where('status', 'active')->count(),
                'inactive' => Listing::where('status', 'inactive')->count(),
                'suspended' => Listing::where('status', 'suspended')->count(),
            ],
        ]);
    }

    /**
     * Get pending listings for moderation
     */
    public function pending(Request $request)
    {
        $listings = Listing::where('status', 'pending')
            ->with(['user', 'category', 'vertical', 'media', 'amenities'])
            ->orderBy('created_at', 'asc')
            ->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $listings,
        ]);
    }

    /**
     * Get single listing
     */
    public function show($id)
    {
        $listing = Listing::with([
            'user',
            'category',
            'vertical',
            'media',
            'amenities',
            'availability',
            'bookings',
            'reviews.user',
        ])->findOrFail($id);

        // Additional statistics
        $stats = [
            'total_bookings' => $listing->bookings()->count(),
            'completed_bookings' => $listing->bookings()->where('status', 'completed')->count(),
            'total_revenue' => $listing->bookings()->where('status', 'completed')->sum('total_amount'),
            'average_rating' => round($listing->reviews()->avg('rating'), 2),
            'total_reviews' => $listing->reviews()->count(),
        ];

        return response()->json([
            'success' => true,
            'data' => $listing,
            'stats' => $stats,
        ]);
    }

    /**
     * Approve listing
     */
    public function approve(Request $request, $id)
    {
        $listing = Listing::where('status', 'pending')->findOrFail($id);

        $listing->update([
            'status' => 'active',
            'approved_at' => now(),
            'approved_by' => auth()->id(),
        ]);

        // Notify provider
        $listing->user->notify(new \App\Notifications\ListingApproved($listing));

        return response()->json([
            'success' => true,
            'message' => 'Listing approved successfully',
            'data' => $listing->fresh(['user', 'category', 'vertical']),
        ]);
    }

    /**
     * Reject listing
     */
    public function reject(Request $request, $id)
    {
        $validated = $request->validate([
            'reason' => 'required|string|max:500',
        ]);

        $listing = Listing::where('status', 'pending')->findOrFail($id);

        $listing->update([
            'status' => 'rejected',
            'rejection_reason' => $validated['reason'],
            'rejected_at' => now(),
            'rejected_by' => auth()->id(),
        ]);

        // Notify provider
        $listing->user->notify(new \App\Notifications\ListingRejected($listing, $validated['reason']));

        return response()->json([
            'success' => true,
            'message' => 'Listing rejected successfully',
            'data' => $listing,
        ]);
    }

    /**
     * Suspend listing
     */
    public function suspend(Request $request, $id)
    {
        $validated = $request->validate([
            'reason' => 'required|string|max:500',
        ]);

        $listing = Listing::findOrFail($id);

        DB::beginTransaction();
        try {
            $listing->update([
                'status' => 'suspended',
                'suspension_reason' => $validated['reason'],
                'suspended_at' => now(),
                'suspended_by' => auth()->id(),
            ]);

            // Cancel all pending and confirmed bookings
            $listing->bookings()
                ->whereIn('status', ['pending', 'confirmed'])
                ->update([
                    'status' => 'cancelled',
                    'cancellation_reason' => 'Listing suspended by admin: ' . $validated['reason'],
                    'cancelled_at' => now(),
                    'cancelled_by' => 'admin',
                ]);

            DB::commit();

            // Notify provider
            $listing->user->notify(new \App\Notifications\ListingSuspended($listing, $validated['reason']));

            return response()->json([
                'success' => true,
                'message' => 'Listing suspended successfully',
                'data' => $listing,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to suspend listing',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Activate listing
     */
    public function activate($id)
    {
        $listing = Listing::findOrFail($id);

        $listing->update([
            'status' => 'active',
            'suspension_reason' => null,
            'suspended_at' => null,
            'suspended_by' => null,
        ]);

        // Notify provider
        $listing->user->notify(new \App\Notifications\ListingActivated($listing));

        return response()->json([
            'success' => true,
            'message' => 'Listing activated successfully',
            'data' => $listing,
        ]);
    }

    /**
     * Update listing
     */
    public function update(Request $request, $id)
    {
        $listing = Listing::findOrFail($id);

        $validated = $request->validate([
            'title' => 'sometimes|string|max:255',
            'description' => 'sometimes|string',
            'price' => 'sometimes|numeric|min:0',
            'status' => 'sometimes|in:pending,active,inactive,suspended,rejected',
            'location' => 'sometimes|string',
            'latitude' => 'sometimes|numeric',
            'longitude' => 'sometimes|numeric',
        ]);

        $listing->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Listing updated successfully',
            'data' => $listing->fresh(['user', 'category', 'vertical']),
        ]);
    }

    /**
     * Delete listing
     */
    public function destroy($id)
    {
        $listing = Listing::findOrFail($id);

        // Check for active bookings
        $activeBookings = $listing->bookings()
            ->whereIn('status', ['pending', 'confirmed'])
            ->count();

        if ($activeBookings > 0) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete listing with active bookings',
            ], 400);
        }

        // Soft delete
        $listing->delete();

        return response()->json([
            'success' => true,
            'message' => 'Listing deleted successfully',
        ]);
    }

    /**
     * Get flagged listings
     */
    public function flagged(Request $request)
    {
        // This would typically come from a reports/flags table
        // For now, return listings with low ratings or high cancellation rate
        $listings = Listing::with(['user', 'category', 'vertical'])
            ->withAvg('reviews as average_rating', 'rating')
            ->having('average_rating', '<', 3)
            ->orWhereHas('bookings', function ($query) {
                $query->where('status', 'cancelled')
                    ->where('cancelled_by', 'provider')
                    ->havingRaw('COUNT(*) >= 3');
            })
            ->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $listings,
        ]);
    }
}
