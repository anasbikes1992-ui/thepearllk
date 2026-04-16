<?php

namespace App\Http\Controllers\Provider;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Listing;
use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProviderDashboardController extends Controller
{
    /**
     * Get provider dashboard statistics
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $listingIds = Listing::where('user_id', $user->id)->pluck('id');

        // Overall statistics
        $stats = [
            'listings' => [
                'total' => Listing::where('user_id', $user->id)->count(),
                'active' => Listing::where('user_id', $user->id)->where('status', 'active')->count(),
                'pending' => Listing::where('user_id', $user->id)->where('status', 'pending')->count(),
                'suspended' => Listing::where('user_id', $user->id)->where('status', 'suspended')->count(),
            ],
            'bookings' => [
                'total' => Booking::whereIn('listing_id', $listingIds)->count(),
                'pending' => Booking::whereIn('listing_id', $listingIds)->where('status', 'pending')->count(),
                'confirmed' => Booking::whereIn('listing_id', $listingIds)->where('status', 'confirmed')->count(),
                'completed' => Booking::whereIn('listing_id', $listingIds)->where('status', 'completed')->count(),
                'cancelled' => Booking::whereIn('listing_id', $listingIds)->where('status', 'cancelled')->count(),
            ],
            'revenue' => [
                'total' => Booking::whereIn('listing_id', $listingIds)
                    ->where('status', 'completed')
                    ->sum('total_amount'),
                'this_month' => Booking::whereIn('listing_id', $listingIds)
                    ->where('status', 'completed')
                    ->whereMonth('created_at', now()->month)
                    ->whereYear('created_at', now()->year)
                    ->sum('total_amount'),
                'last_month' => Booking::whereIn('listing_id', $listingIds)
                    ->where('status', 'completed')
                    ->whereMonth('created_at', now()->subMonth()->month)
                    ->whereYear('created_at', now()->subMonth()->year)
                    ->sum('total_amount'),
            ],
            'reviews' => [
                'total' => Review::whereIn('listing_id', $listingIds)->count(),
                'average_rating' => round(Review::whereIn('listing_id', $listingIds)->avg('rating'), 2),
                'recent' => Review::whereIn('listing_id', $listingIds)
                    ->where('created_at', '>=', now()->subDays(30))
                    ->count(),
            ],
        ];

        // Calculate commission and net revenue
        $commissionRate = config('business.commission_rate', 0.20);
        $stats['revenue']['commission'] = $stats['revenue']['total'] * $commissionRate;
        $stats['revenue']['net'] = $stats['revenue']['total'] * (1 - $commissionRate);
        $stats['revenue']['this_month_net'] = $stats['revenue']['this_month'] * (1 - $commissionRate);
        $stats['revenue']['last_month_net'] = $stats['revenue']['last_month'] * (1 - $commissionRate);

        // Growth percentage
        if ($stats['revenue']['last_month'] > 0) {
            $stats['revenue']['growth_percentage'] = round(
                (($stats['revenue']['this_month'] - $stats['revenue']['last_month']) / $stats['revenue']['last_month']) * 100,
                2
            );
        } else {
            $stats['revenue']['growth_percentage'] = 0;
        }

        return response()->json([
            'success' => true,
            'data' => $stats,
        ]);
    }

    /**
     * Get recent bookings
     */
    public function recentBookings(Request $request)
    {
        $listingIds = Listing::where('user_id', $request->user()->id)->pluck('id');

        $bookings = Booking::whereIn('listing_id', $listingIds)
            ->with(['listing', 'user'])
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        return response()->json([
            'success' => true,
            'data' => $bookings,
        ]);
    }

    /**
     * Get upcoming schedule
     */
    public function upcomingSchedule(Request $request)
    {
        $listingIds = Listing::where('user_id', $request->user()->id)->pluck('id');

        $schedule = Booking::whereIn('listing_id', $listingIds)
            ->whereIn('status', ['confirmed', 'pending'])
            ->where('start_date', '>=', now())
            ->with(['listing', 'user'])
            ->orderBy('start_date', 'asc')
            ->limit(20)
            ->get()
            ->groupBy(function ($booking) {
                return $booking->start_date->format('Y-m-d');
            });

        return response()->json([
            'success' => true,
            'data' => $schedule,
        ]);
    }

    /**
     * Get performance metrics
     */
    public function performanceMetrics(Request $request)
    {
        $user = $request->user();
        $listingIds = Listing::where('user_id', $user->id)->pluck('id');

        // Response time (average time to accept bookings)
        $avgResponseTime = Booking::whereIn('listing_id', $listingIds)
            ->where('status', 'confirmed')
            ->whereNotNull('confirmed_at')
            ->selectRaw('AVG(TIMESTAMPDIFF(HOUR, created_at, confirmed_at)) as avg_hours')
            ->value('avg_hours');

        // Acceptance rate
        $totalRequests = Booking::whereIn('listing_id', $listingIds)
            ->whereIn('status', ['confirmed', 'cancelled'])
            ->count();
        $acceptedRequests = Booking::whereIn('listing_id', $listingIds)
            ->where('status', 'confirmed')
            ->count();
        $acceptanceRate = $totalRequests > 0 ? ($acceptedRequests / $totalRequests) * 100 : 0;

        // Cancellation rate
        $completedBookings = Booking::whereIn('listing_id', $listingIds)
            ->where('status', 'completed')
            ->count();
        $cancelledBookings = Booking::whereIn('listing_id', $listingIds)
            ->where('status', 'cancelled')
            ->where('cancelled_by', 'provider')
            ->count();
        $totalBookings = $completedBookings + $cancelledBookings;
        $cancellationRate = $totalBookings > 0 ? ($cancelledBookings / $totalBookings) * 100 : 0;

        // Listing views to bookings conversion
        $totalViews = Listing::where('user_id', $user->id)->sum('views_count');
        $conversionRate = $totalViews > 0 ? ($totalRequests / $totalViews) * 100 : 0;

        // Average booking value
        $avgBookingValue = Booking::whereIn('listing_id', $listingIds)
            ->where('status', 'completed')
            ->avg('total_amount');

        return response()->json([
            'success' => true,
            'data' => [
                'response_time' => [
                    'hours' => round($avgResponseTime ?? 0, 1),
                    'rating' => $this->getRatingFromResponseTime($avgResponseTime),
                ],
                'acceptance_rate' => [
                    'percentage' => round($acceptanceRate, 2),
                    'accepted' => $acceptedRequests,
                    'total' => $totalRequests,
                    'rating' => $this->getRatingFromPercentage($acceptanceRate),
                ],
                'cancellation_rate' => [
                    'percentage' => round($cancellationRate, 2),
                    'cancelled' => $cancelledBookings,
                    'total' => $totalBookings,
                    'rating' => $this->getRatingFromCancellationRate($cancellationRate),
                ],
                'conversion_rate' => [
                    'percentage' => round($conversionRate, 2),
                    'bookings' => $totalRequests,
                    'views' => $totalViews,
                ],
                'average_booking_value' => round($avgBookingValue ?? 0, 2),
            ],
        ]);
    }

    /**
     * Get rating from response time
     */
    private function getRatingFromResponseTime($hours)
    {
        if ($hours === null) return 'N/A';
        if ($hours <= 1) return 'Excellent';
        if ($hours <= 6) return 'Good';
        if ($hours <= 24) return 'Average';
        return 'Needs Improvement';
    }

    /**
     * Get rating from percentage (acceptance rate)
     */
    private function getRatingFromPercentage($percentage)
    {
        if ($percentage >= 90) return 'Excellent';
        if ($percentage >= 75) return 'Good';
        if ($percentage >= 60) return 'Average';
        return 'Needs Improvement';
    }

    /**
     * Get rating from cancellation rate (lower is better)
     */
    private function getRatingFromCancellationRate($percentage)
    {
        if ($percentage <= 5) return 'Excellent';
        if ($percentage <= 10) return 'Good';
        if ($percentage <= 20) return 'Average';
        return 'Needs Improvement';
    }

    /**
     * Get recent reviews
     */
    public function recentReviews(Request $request)
    {
        $listingIds = Listing::where('user_id', $request->user()->id)->pluck('id');

        $reviews = Review::whereIn('listing_id', $listingIds)
            ->with(['user', 'listing'])
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        return response()->json([
            'success' => true,
            'data' => $reviews,
        ]);
    }

    /**
     * Get revenue chart data
     */
    public function revenueChart(Request $request)
    {
        $period = $request->get('period', '12months'); // 7days, 30days, 12months
        $listingIds = Listing::where('user_id', $request->user()->id)->pluck('id');

        $data = [];

        switch ($period) {
            case '7days':
                for ($i = 6; $i >= 0; $i--) {
                    $date = now()->subDays($i);
                    $revenue = Booking::whereIn('listing_id', $listingIds)
                        ->where('status', 'completed')
                        ->whereDate('created_at', $date)
                        ->sum('total_amount');
                    $data[] = [
                        'date' => $date->format('Y-m-d'),
                        'label' => $date->format('D'),
                        'revenue' => round($revenue, 2),
                    ];
                }
                break;

            case '30days':
                for ($i = 29; $i >= 0; $i--) {
                    $date = now()->subDays($i);
                    $revenue = Booking::whereIn('listing_id', $listingIds)
                        ->where('status', 'completed')
                        ->whereDate('created_at', $date)
                        ->sum('total_amount');
                    $data[] = [
                        'date' => $date->format('Y-m-d'),
                        'label' => $date->format('M d'),
                        'revenue' => round($revenue, 2),
                    ];
                }
                break;

            case '12months':
            default:
                for ($i = 11; $i >= 0; $i--) {
                    $date = now()->subMonths($i);
                    $revenue = Booking::whereIn('listing_id', $listingIds)
                        ->where('status', 'completed')
                        ->whereMonth('created_at', $date->month)
                        ->whereYear('created_at', $date->year)
                        ->sum('total_amount');
                    $data[] = [
                        'month' => $date->format('Y-m'),
                        'label' => $date->format('M Y'),
                        'revenue' => round($revenue, 2),
                    ];
                }
                break;
        }

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }

    /**
     * Get top performing listings
     */
    public function topListings(Request $request)
    {
        $listings = Listing::where('user_id', $request->user()->id)
            ->select('id', 'title', 'price', 'status')
            ->withCount(['bookings as total_bookings' => function ($query) {
                $query->where('status', 'completed');
            }])
            ->withSum(['bookings as total_revenue' => function ($query) {
                $query->where('status', 'completed');
            }], 'total_amount')
            ->withAvg('reviews as average_rating', 'rating')
            ->orderBy('total_revenue', 'desc')
            ->limit(5)
            ->get()
            ->map(function ($listing) {
                $listing->average_rating = round($listing->average_rating ?? 0, 2);
                return $listing;
            });

        return response()->json([
            'success' => true,
            'data' => $listings,
        ]);
    }
}
