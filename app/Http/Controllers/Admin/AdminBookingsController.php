<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminBookingsController extends Controller
{
    /**
     * Get all bookings with filters
     */
    public function index(Request $request)
    {
        $query = Booking::with(['listing', 'user', 'payment']);

        // Filter by status
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        // Filter by date range
        if ($request->has('start_date')) {
            $query->where('start_date', '>=', $request->start_date);
        }
        if ($request->has('end_date')) {
            $query->where('end_date', '<=', $request->end_date);
        }

        // Filter by user
        if ($request->has('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        // Filter by listing
        if ($request->has('listing_id')) {
            $query->where('listing_id', $request->listing_id);
        }

        // Search
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('booking_reference', 'like', "%{$search}%")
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

        $bookings = $query->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $bookings,
            'stats' => [
                'total' => Booking::count(),
                'pending' => Booking::where('status', 'pending')->count(),
                'confirmed' => Booking::where('status', 'confirmed')->count(),
                'completed' => Booking::where('status', 'completed')->count(),
                'cancelled' => Booking::where('status', 'cancelled')->count(),
                'total_revenue' => Booking::where('status', 'completed')->sum('total_amount'),
            ],
        ]);
    }

    /**
     * Get single booking
     */
    public function show($id)
    {
        $booking = Booking::with([
            'listing.user',
            'user',
            'payment',
            'reviews',
        ])->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $booking,
        ]);
    }

    /**
     * Cancel booking
     */
    public function cancel(Request $request, $id)
    {
        $validated = $request->validate([
            'reason' => 'required|string|max:500',
        ]);

        $booking = Booking::with('payment')->findOrFail($id);

        if (!in_array($booking->status, ['pending', 'confirmed'])) {
            return response()->json([
                'success' => false,
                'message' => 'Only pending or confirmed bookings can be cancelled',
            ], 400);
        }

        DB::beginTransaction();
        try {
            $booking->update([
                'status' => 'cancelled',
                'cancellation_reason' => $validated['reason'],
                'cancelled_at' => now(),
                'cancelled_by' => 'admin',
            ]);

            // Process refund if payment was completed
            if ($booking->payment && $booking->payment->status === 'completed') {
                $booking->payment->update([
                    'status' => 'refunded',
                    'refunded_at' => now(),
                ]);

                // TODO: Process actual refund via payment gateway
            }

            DB::commit();

            // Notify customer and provider
            $booking->user->notify(new \App\Notifications\BookingCancelledByAdmin($booking, $validated['reason']));
            $booking->listing->user->notify(new \App\Notifications\BookingCancelledByAdmin($booking, $validated['reason']));

            return response()->json([
                'success' => true,
                'message' => 'Booking cancelled successfully',
                'data' => $booking->fresh(['listing', 'user', 'payment']),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to cancel booking',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Update booking
     */
    public function update(Request $request, $id)
    {
        $booking = Booking::findOrFail($id);

        $validated = $request->validate([
            'status' => 'sometimes|in:pending,confirmed,completed,cancelled',
            'start_date' => 'sometimes|date',
            'end_date' => 'sometimes|date|after:start_date',
            'guests_count' => 'sometimes|integer|min:1',
        ]);

        $booking->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Booking updated successfully',
            'data' => $booking->fresh(['listing', 'user', 'payment']),
        ]);
    }

    /**
     * Get disputed bookings
     */
    public function disputed(Request $request)
    {
        // This would typically come from a disputes table
        // For now, return cancelled bookings with disputes flag
        $bookings = Booking::where('status', 'cancelled')
            ->where('has_dispute', true)
            ->with(['listing', 'user', 'payment'])
            ->orderBy('created_at', 'desc')
            ->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $bookings,
        ]);
    }

    /**
     * Resolve dispute
     */
    public function resolveDispute(Request $request, $id)
    {
        $validated = $request->validate([
            'resolution' => 'required|string|max:1000',
            'refund_amount' => 'sometimes|numeric|min:0',
        ]);

        $booking = Booking::findOrFail($id);

        DB::beginTransaction();
        try {
            $booking->update([
                'has_dispute' => false,
                'dispute_resolution' => $validated['resolution'],
                'dispute_resolved_at' => now(),
                'dispute_resolved_by' => auth()->id(),
            ]);

            // Process partial refund if specified
            if (isset($validated['refund_amount']) && $validated['refund_amount'] > 0) {
                // TODO: Process partial refund via payment gateway
            }

            DB::commit();

            // Notify both parties
            $booking->user->notify(new \App\Notifications\DisputeResolved($booking, $validated['resolution']));
            $booking->listing->user->notify(new \App\Notifications\DisputeResolved($booking, $validated['resolution']));

            return response()->json([
                'success' => true,
                'message' => 'Dispute resolved successfully',
                'data' => $booking,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to resolve dispute',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get booking statistics
     */
    public function statistics(Request $request)
    {
        $period = $request->get('period', '30days'); // 7days, 30days, 12months

        $stats = [
            'overview' => [
                'total_bookings' => Booking::count(),
                'total_revenue' => Booking::where('status', 'completed')->sum('total_amount'),
                'average_booking_value' => Booking::where('status', 'completed')->avg('total_amount'),
                'cancellation_rate' => $this->calculateCancellationRate(),
            ],
            'by_status' => [
                'pending' => Booking::where('status', 'pending')->count(),
                'confirmed' => Booking::where('status', 'confirmed')->count(),
                'completed' => Booking::where('status', 'completed')->count(),
                'cancelled' => Booking::where('status', 'cancelled')->count(),
            ],
            'trend' => $this->getBookingTrend($period),
        ];

        return response()->json([
            'success' => true,
            'data' => $stats,
        ]);
    }

    /**
     * Calculate cancellation rate
     */
    private function calculateCancellationRate()
    {
        $total = Booking::whereIn('status', ['completed', 'cancelled'])->count();
        $cancelled = Booking::where('status', 'cancelled')->count();

        return $total > 0 ? round(($cancelled / $total) * 100, 2) : 0;
    }

    /**
     * Get booking trend
     */
    private function getBookingTrend($period)
    {
        $trend = [];

        switch ($period) {
            case '7days':
                for ($i = 6; $i >= 0; $i--) {
                    $date = now()->subDays($i);
                    $count = Booking::whereDate('created_at', $date)->count();
                    $revenue = Booking::whereDate('created_at', $date)
                        ->where('status', 'completed')
                        ->sum('total_amount');
                    $trend[] = [
                        'date' => $date->format('Y-m-d'),
                        'label' => $date->format('D'),
                        'bookings' => $count,
                        'revenue' => round($revenue, 2),
                    ];
                }
                break;

            case '30days':
                for ($i = 29; $i >= 0; $i--) {
                    $date = now()->subDays($i);
                    $count = Booking::whereDate('created_at', $date)->count();
                    $revenue = Booking::whereDate('created_at', $date)
                        ->where('status', 'completed')
                        ->sum('total_amount');
                    $trend[] = [
                        'date' => $date->format('Y-m-d'),
                        'label' => $date->format('M d'),
                        'bookings' => $count,
                        'revenue' => round($revenue, 2),
                    ];
                }
                break;

            case '12months':
            default:
                for ($i = 11; $i >= 0; $i--) {
                    $date = now()->subMonths($i);
                    $count = Booking::whereMonth('created_at', $date->month)
                        ->whereYear('created_at', $date->year)
                        ->count();
                    $revenue = Booking::whereMonth('created_at', $date->month)
                        ->whereYear('created_at', $date->year)
                        ->where('status', 'completed')
                        ->sum('total_amount');
                    $trend[] = [
                        'month' => $date->format('Y-m'),
                        'label' => $date->format('M Y'),
                        'bookings' => $count,
                        'revenue' => round($revenue, 2),
                    ];
                }
                break;
        }

        return $trend;
    }
}
