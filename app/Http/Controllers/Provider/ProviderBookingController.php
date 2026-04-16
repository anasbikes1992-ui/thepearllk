<?php

namespace App\Http\Controllers\Provider;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Listing;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProviderBookingController extends Controller
{
    /**
     * Get all bookings for provider's listings
     */
    public function index(Request $request)
    {
        // Get listing IDs owned by provider
        $listingIds = Listing::where('user_id', $request->user()->id)
            ->pluck('id');

        $query = Booking::whereIn('listing_id', $listingIds)
            ->with(['listing', 'user', 'payment']);

        // Filter by status
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        // Filter by listing
        if ($request->has('listing_id')) {
            $query->where('listing_id', $request->listing_id);
        }

        // Filter by date range
        if ($request->has('start_date')) {
            $query->where('start_date', '>=', $request->start_date);
        }
        if ($request->has('end_date')) {
            $query->where('end_date', '<=', $request->end_date);
        }

        // Search by booking reference or guest name
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('booking_reference', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($uq) use ($search) {
                        $uq->where('name', 'like', "%{$search}%");
                    });
            });
        }

        // Sort
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);

        $bookings = $query->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $bookings,
            'stats' => [
                'total' => Booking::whereIn('listing_id', $listingIds)->count(),
                'pending' => Booking::whereIn('listing_id', $listingIds)->where('status', 'pending')->count(),
                'confirmed' => Booking::whereIn('listing_id', $listingIds)->where('status', 'confirmed')->count(),
                'completed' => Booking::whereIn('listing_id', $listingIds)->where('status', 'completed')->count(),
                'cancelled' => Booking::whereIn('listing_id', $listingIds)->where('status', 'cancelled')->count(),
            ],
        ]);
    }

    /**
     * Get single booking details
     */
    public function show($id)
    {
        $listingIds = Listing::where('user_id', auth()->id())->pluck('id');

        $booking = Booking::whereIn('listing_id', $listingIds)
            ->where('id', $id)
            ->with(['listing', 'user', 'payment', 'reviews'])
            ->firstOrFail();

        return response()->json([
            'success' => true,
            'data' => $booking,
        ]);
    }

    /**
     * Accept/Confirm booking
     */
    public function accept($id)
    {
        $listingIds = Listing::where('user_id', auth()->id())->pluck('id');

        $booking = Booking::whereIn('listing_id', $listingIds)
            ->where('id', $id)
            ->where('status', 'pending')
            ->firstOrFail();

        DB::beginTransaction();
        try {
            $booking->update([
                'status' => 'confirmed',
                'confirmed_at' => now(),
            ]);

            // Send notification to customer
            $booking->user->notify(new \App\Notifications\BookingConfirmed($booking));

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Booking confirmed successfully',
                'data' => $booking->fresh(['listing', 'user']),
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to confirm booking',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Reject booking
     */
    public function reject(Request $request, $id)
    {
        $validated = $request->validate([
            'reason' => 'required|string|max:500',
        ]);

        $listingIds = Listing::where('user_id', auth()->id())->pluck('id');

        $booking = Booking::whereIn('listing_id', $listingIds)
            ->where('id', $id)
            ->where('status', 'pending')
            ->firstOrFail();

        DB::beginTransaction();
        try {
            $booking->update([
                'status' => 'cancelled',
                'cancellation_reason' => $validated['reason'],
                'cancelled_at' => now(),
                'cancelled_by' => 'provider',
            ]);

            // Process refund if payment was made
            if ($booking->payment && $booking->payment->status === 'completed') {
                // Refund logic here (Stripe, etc.)
                $booking->payment->update(['status' => 'refunded']);
            }

            // Send notification to customer
            $booking->user->notify(new \App\Notifications\BookingRejected($booking, $validated['reason']));

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Booking rejected and customer notified',
                'data' => $booking->fresh(['listing', 'user']),
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to reject booking',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Complete booking
     */
    public function complete($id)
    {
        $listingIds = Listing::where('user_id', auth()->id())->pluck('id');

        $booking = Booking::whereIn('listing_id', $listingIds)
            ->where('id', $id)
            ->where('status', 'confirmed')
            ->firstOrFail();

        // Check if end date has passed
        if (now()->lt($booking->end_date)) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot complete booking before end date',
            ], 400);
        }

        DB::beginTransaction();
        try {
            $booking->update([
                'status' => 'completed',
                'completed_at' => now(),
            ]);

            // Send notification to customer for review
            $booking->user->notify(new \App\Notifications\BookingCompleted($booking));

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Booking marked as completed',
                'data' => $booking->fresh(['listing', 'user']),
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to complete booking',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get upcoming bookings
     */
    public function upcoming(Request $request)
    {
        $listingIds = Listing::where('user_id', $request->user()->id)->pluck('id');

        $bookings = Booking::whereIn('listing_id', $listingIds)
            ->whereIn('status', ['confirmed', 'pending'])
            ->where('start_date', '>=', now())
            ->with(['listing', 'user'])
            ->orderBy('start_date', 'asc')
            ->limit(10)
            ->get();

        return response()->json([
            'success' => true,
            'data' => $bookings,
        ]);
    }

    /**
     * Get calendar availability
     */
    public function calendar(Request $request)
    {
        $validated = $request->validate([
            'listing_id' => 'required|exists:listings,id',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
        ]);

        $listing = Listing::where('id', $validated['listing_id'])
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        $bookings = Booking::where('listing_id', $listing->id)
            ->whereIn('status', ['confirmed', 'pending'])
            ->where(function ($query) use ($validated) {
                $query->whereBetween('start_date', [$validated['start_date'], $validated['end_date']])
                    ->orWhereBetween('end_date', [$validated['start_date'], $validated['end_date']])
                    ->orWhere(function ($q) use ($validated) {
                        $q->where('start_date', '<=', $validated['start_date'])
                            ->where('end_date', '>=', $validated['end_date']);
                    });
            })
            ->get(['id', 'start_date', 'end_date', 'status', 'guests']);

        return response()->json([
            'success' => true,
            'data' => [
                'listing' => $listing->only(['id', 'title', 'max_guests']),
                'bookings' => $bookings,
                'blocked_dates' => $this->getBlockedDates($listing, $validated['start_date'], $validated['end_date']),
            ],
        ]);
    }

    /**
     * Get blocked dates for listing
     */
    private function getBlockedDates($listing, $startDate, $endDate)
    {
        // This would fetch custom blocked dates from availability table
        return $listing->availability()
            ->where('is_available', false)
            ->whereBetween('date', [$startDate, $endDate])
            ->pluck('date')
            ->toArray();
    }

    /**
     * Add note to booking
     */
    public function addNote(Request $request, $id)
    {
        $validated = $request->validate([
            'note' => 'required|string|max:1000',
        ]);

        $listingIds = Listing::where('user_id', auth()->id())->pluck('id');

        $booking = Booking::whereIn('listing_id', $listingIds)
            ->where('id', $id)
            ->firstOrFail();

        $notes = $booking->notes ?? [];
        $notes[] = [
            'text' => $validated['note'],
            'created_by' => 'provider',
            'created_at' => now()->toISOString(),
        ];

        $booking->update(['notes' => $notes]);

        return response()->json([
            'success' => true,
            'message' => 'Note added successfully',
            'data' => $booking->fresh(),
        ]);
    }
}
