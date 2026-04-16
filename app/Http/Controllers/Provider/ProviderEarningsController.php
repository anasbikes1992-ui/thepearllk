<?php

namespace App\Http\Controllers\Provider;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Listing;
use App\Models\Payout;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProviderEarningsController extends Controller
{
    /**
     * Get earnings overview
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $listingIds = Listing::where('user_id', $user->id)->pluck('id');

        // Calculate total earnings
        $totalEarnings = Booking::whereIn('listing_id', $listingIds)
            ->where('status', 'completed')
            ->sum('total_amount');

        // Calculate platform commission (assuming 20%)
        $commissionRate = config('business.commission_rate', 0.20);
        $totalCommission = $totalEarnings * $commissionRate;
        $netEarnings = $totalEarnings - $totalCommission;

        // Calculate paid out amount
        $paidOut = Payout::where('user_id', $user->id)
            ->where('status', 'completed')
            ->sum('amount');

        // Calculate pending payout
        $pendingPayout = $netEarnings - $paidOut;

        // Get earnings by month (last 12 months)
        $monthlyEarnings = Booking::whereIn('listing_id', $listingIds)
            ->where('status', 'completed')
            ->where('created_at', '>=', now()->subMonths(12))
            ->select(
                DB::raw('DATE_FORMAT(created_at, "%Y-%m") as month'),
                DB::raw('SUM(total_amount) as gross'),
                DB::raw('SUM(total_amount * ' . $commissionRate . ') as commission'),
                DB::raw('SUM(total_amount * ' . (1 - $commissionRate) . ') as net'),
                DB::raw('COUNT(*) as bookings')
            )
            ->groupBy('month')
            ->orderBy('month', 'desc')
            ->get();

        // Get earnings by listing
        $earningsByListing = Listing::where('user_id', $user->id)
            ->select('id', 'title')
            ->withCount(['bookings as total_bookings' => function ($query) {
                $query->where('status', 'completed');
            }])
            ->withSum(['bookings as gross_earnings' => function ($query) {
                $query->where('status', 'completed');
            }], 'total_amount')
            ->get()
            ->map(function ($listing) use ($commissionRate) {
                $listing->commission = ($listing->gross_earnings ?? 0) * $commissionRate;
                $listing->net_earnings = ($listing->gross_earnings ?? 0) * (1 - $commissionRate);
                return $listing;
            });

        return response()->json([
            'success' => true,
            'data' => [
                'summary' => [
                    'total_earnings' => round($totalEarnings, 2),
                    'platform_commission' => round($totalCommission, 2),
                    'net_earnings' => round($netEarnings, 2),
                    'paid_out' => round($paidOut, 2),
                    'available_for_payout' => round($pendingPayout, 2),
                    'commission_rate' => $commissionRate * 100,
                ],
                'monthly_earnings' => $monthlyEarnings,
                'earnings_by_listing' => $earningsByListing,
            ],
        ]);
    }

    /**
     * Get transaction history
     */
    public function transactions(Request $request)
    {
        $listingIds = Listing::where('user_id', $request->user()->id)->pluck('id');

        $query = Booking::whereIn('listing_id', $listingIds)
            ->where('status', 'completed')
            ->with(['listing', 'user', 'payment']);

        // Filter by date range
        if ($request->has('start_date')) {
            $query->where('created_at', '>=', $request->start_date);
        }
        if ($request->has('end_date')) {
            $query->where('created_at', '<=', $request->end_date);
        }

        // Filter by listing
        if ($request->has('listing_id')) {
            $query->where('listing_id', $request->listing_id);
        }

        $transactions = $query->orderBy('created_at', 'desc')
            ->paginate($request->get('per_page', 20));

        $commissionRate = config('business.commission_rate', 0.20);

        $transactions->getCollection()->transform(function ($booking) use ($commissionRate) {
            return [
                'id' => $booking->id,
                'booking_reference' => $booking->booking_reference,
                'listing' => $booking->listing->only(['id', 'title']),
                'customer' => $booking->user->only(['id', 'name']),
                'date' => $booking->created_at->toISOString(),
                'gross_amount' => $booking->total_amount,
                'commission' => round($booking->total_amount * $commissionRate, 2),
                'net_amount' => round($booking->total_amount * (1 - $commissionRate), 2),
                'payment_method' => $booking->payment->payment_method ?? 'N/A',
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $transactions,
        ]);
    }

    /**
     * Get payout history
     */
    public function payouts(Request $request)
    {
        $payouts = Payout::where('user_id', $request->user()->id)
            ->orderBy('created_at', 'desc')
            ->paginate($request->get('per_page', 20));

        return response()->json([
            'success' => true,
            'data' => $payouts,
        ]);
    }

    /**
     * Request payout
     */
    public function requestPayout(Request $request)
    {
        $validated = $request->validate([
            'amount' => 'required|numeric|min:100', // Minimum payout amount
            'bank_account_id' => 'required|exists:bank_accounts,id',
            'note' => 'nullable|string|max:500',
        ]);

        $user = $request->user();
        $listingIds = Listing::where('user_id', $user->id)->pluck('id');

        // Calculate available balance
        $totalEarnings = Booking::whereIn('listing_id', $listingIds)
            ->where('status', 'completed')
            ->sum('total_amount');

        $commissionRate = config('business.commission_rate', 0.20);
        $netEarnings = $totalEarnings * (1 - $commissionRate);

        $paidOut = Payout::where('user_id', $user->id)
            ->whereIn('status', ['completed', 'processing'])
            ->sum('amount');

        $availableBalance = $netEarnings - $paidOut;

        // Check if requested amount is available
        if ($validated['amount'] > $availableBalance) {
            return response()->json([
                'success' => false,
                'message' => 'Insufficient balance for payout',
                'available_balance' => round($availableBalance, 2),
            ], 400);
        }

        // Check for pending payout requests
        $pendingPayout = Payout::where('user_id', $user->id)
            ->where('status', 'pending')
            ->first();

        if ($pendingPayout) {
            return response()->json([
                'success' => false,
                'message' => 'You already have a pending payout request',
            ], 400);
        }

        DB::beginTransaction();
        try {
            $payout = Payout::create([
                'user_id' => $user->id,
                'amount' => $validated['amount'],
                'bank_account_id' => $validated['bank_account_id'],
                'status' => 'pending',
                'request_note' => $validated['note'] ?? null,
                'requested_at' => now(),
            ]);

            // Notify admin
            // Admin notification logic here

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Payout request submitted successfully',
                'data' => $payout,
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to submit payout request',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Cancel pending payout request
     */
    public function cancelPayout($id)
    {
        $payout = Payout::where('id', $id)
            ->where('user_id', auth()->id())
            ->where('status', 'pending')
            ->firstOrFail();

        $payout->update([
            'status' => 'cancelled',
            'cancelled_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Payout request cancelled',
        ]);
    }

    /**
     * Get earnings analytics
     */
    public function analytics(Request $request)
    {
        $user = $request->user();
        $listingIds = Listing::where('user_id', $user->id)->pluck('id');
        $commissionRate = config('business.commission_rate', 0.20);

        // Current month vs last month
        $currentMonth = Booking::whereIn('listing_id', $listingIds)
            ->where('status', 'completed')
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->sum('total_amount');

        $lastMonth = Booking::whereIn('listing_id', $listingIds)
            ->where('status', 'completed')
            ->whereMonth('created_at', now()->subMonth()->month)
            ->whereYear('created_at', now()->subMonth()->year)
            ->sum('total_amount');

        $growthPercentage = $lastMonth > 0 ? (($currentMonth - $lastMonth) / $lastMonth) * 100 : 0;

        // Average booking value
        $avgBookingValue = Booking::whereIn('listing_id', $listingIds)
            ->where('status', 'completed')
            ->avg('total_amount');

        // Top performing listing
        $topListing = Listing::where('user_id', $user->id)
            ->withSum(['bookings as earnings' => function ($query) {
                $query->where('status', 'completed');
            }], 'total_amount')
            ->orderBy('earnings', 'desc')
            ->first();

        return response()->json([
            'success' => true,
            'data' => [
                'current_month' => [
                    'gross' => round($currentMonth, 2),
                    'net' => round($currentMonth * (1 - $commissionRate), 2),
                ],
                'last_month' => [
                    'gross' => round($lastMonth, 2),
                    'net' => round($lastMonth * (1 - $commissionRate), 2),
                ],
                'growth_percentage' => round($growthPercentage, 2),
                'average_booking_value' => round($avgBookingValue, 2),
                'top_performing_listing' => $topListing ? [
                    'id' => $topListing->id,
                    'title' => $topListing->title,
                    'earnings' => round($topListing->earnings * (1 - $commissionRate), 2),
                ] : null,
            ],
        ]);
    }
}
