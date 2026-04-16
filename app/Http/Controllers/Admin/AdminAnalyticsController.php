<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Listing;
use App\Models\User;
use App\Models\Review;
use App\Models\Payout;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminAnalyticsController extends Controller
{
    /**
     * Get platform overview statistics
     */
    public function overview(Request $request)
    {
        $period = $request->get('period', '30days'); // 7days, 30days, 12months

        $stats = [
            'users' => [
                'total' => User::count(),
                'customers' => User::where('role', 'customer')->count(),
                'providers' => User::where('role', 'provider')->count(),
                'new_this_month' => User::whereMonth('created_at', now()->month)
                    ->whereYear('created_at', now()->year)
                    ->count(),
            ],
            'listings' => [
                'total' => Listing::count(),
                'active' => Listing::where('status', 'active')->count(),
                'pending' => Listing::where('status', 'pending')->count(),
                'by_vertical' => $this->getListingsByVertical(),
            ],
            'bookings' => [
                'total' => Booking::count(),
                'completed' => Booking::where('status', 'completed')->count(),
                'pending' => Booking::where('status', 'pending')->count(),
                'confirmed' => Booking::where('status', 'confirmed')->count(),
                'this_month' => Booking::whereMonth('created_at', now()->month)
                    ->whereYear('created_at', now()->year)
                    ->count(),
            ],
            'revenue' => [
                'total' => Booking::where('status', 'completed')->sum('total_amount'),
                'this_month' => Booking::where('status', 'completed')
                    ->whereMonth('created_at', now()->month)
                    ->whereYear('created_at', now()->year)
                    ->sum('total_amount'),
                'last_month' => Booking::where('status', 'completed')
                    ->whereMonth('created_at', now()->subMonth()->month)
                    ->whereYear('created_at', now()->subMonth()->year)
                    ->sum('total_amount'),
                'commission' => $this->calculateTotalCommission(),
            ],
            'reviews' => [
                'total' => Review::count(),
                'average_rating' => round(Review::avg('rating'), 2),
                'this_month' => Review::whereMonth('created_at', now()->month)
                    ->whereYear('created_at', now()->year)
                    ->count(),
            ],
        ];

        return response()->json([
            'success' => true,
            'data' => $stats,
        ]);
    }

    /**
     * Get revenue analytics
     */
    public function revenue(Request $request)
    {
        $period = $request->get('period', '12months'); // 7days, 30days, 12months

        $data = [
            'overview' => [
                'total_revenue' => Booking::where('status', 'completed')->sum('total_amount'),
                'total_commission' => $this->calculateTotalCommission(),
                'average_booking_value' => round(Booking::where('status', 'completed')->avg('total_amount'), 2),
            ],
            'trend' => $this->getRevenueTrend($period),
            'by_vertical' => $this->getRevenueByVertical(),
            'top_listings' => $this->getTopListingsByRevenue(),
        ];

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }

    /**
     * Get user analytics
     */
    public function users(Request $request)
    {
        $period = $request->get('period', '12months');

        $data = [
            'overview' => [
                'total_users' => User::count(),
                'customers' => User::where('role', 'customer')->count(),
                'providers' => User::where('role', 'provider')->count(),
                'active_users' => User::where('status', 'active')->count(),
            ],
            'growth_trend' => $this->getUserGrowthTrend($period),
            'by_status' => [
                'active' => User::where('status', 'active')->count(),
                'suspended' => User::where('status', 'suspended')->count(),
                'banned' => User::where('status', 'banned')->count(),
            ],
        ];

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }

    /**
     * Get booking analytics
     */
    public function bookings(Request $request)
    {
        $period = $request->get('period', '12months');

        $data = [
            'overview' => [
                'total_bookings' => Booking::count(),
                'completed' => Booking::where('status', 'completed')->count(),
                'pending' => Booking::where('status', 'pending')->count(),
                'cancelled' => Booking::where('status', 'cancelled')->count(),
                'cancellation_rate' => $this->calculateCancellationRate(),
            ],
            'trend' => $this->getBookingTrend($period),
            'by_vertical' => $this->getBookingsByVertical(),
        ];

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }

    /**
     * Export analytics data
     */
    public function export(Request $request)
    {
        $type = $request->get('type', 'overview'); // overview, revenue, users, bookings

        // TODO: Implement actual export to CSV/Excel
        // For now, return JSON data

        switch ($type) {
            case 'revenue':
                $data = $this->revenue($request)->getData()->data;
                break;
            case 'users':
                $data = $this->users($request)->getData()->data;
                break;
            case 'bookings':
                $data = $this->bookings($request)->getData()->data;
                break;
            default:
                $data = $this->overview($request)->getData()->data;
                break;
        }

        return response()->json([
            'success' => true,
            'message' => 'Export data prepared',
            'data' => $data,
        ]);
    }

    // Helper methods

    private function getListingsByVertical()
    {
        return DB::table('listings')
            ->join('verticals', 'listings.vertical_id', '=', 'verticals.id')
            ->select('verticals.name', DB::raw('COUNT(listings.id) as count'))
            ->groupBy('verticals.name')
            ->get();
    }

    private function calculateTotalCommission()
    {
        $commissionRate = config('business.commission_rate', 0.20);
        $totalRevenue = Booking::where('status', 'completed')->sum('total_amount');
        return round($totalRevenue * $commissionRate, 2);
    }

    private function getRevenueTrend($period)
    {
        $trend = [];

        switch ($period) {
            case '7days':
                for ($i = 6; $i >= 0; $i--) {
                    $date = now()->subDays($i);
                    $revenue = Booking::whereDate('created_at', $date)
                        ->where('status', 'completed')
                        ->sum('total_amount');
                    $trend[] = [
                        'date' => $date->format('Y-m-d'),
                        'label' => $date->format('D'),
                        'revenue' => round($revenue, 2),
                    ];
                }
                break;

            case '30days':
                for ($i = 29; $i >= 0; $i--) {
                    $date = now()->subDays($i);
                    $revenue = Booking::whereDate('created_at', $date)
                        ->where('status', 'completed')
                        ->sum('total_amount');
                    $trend[] = [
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
                    $revenue = Booking::whereMonth('created_at', $date->month)
                        ->whereYear('created_at', $date->year)
                        ->where('status', 'completed')
                        ->sum('total_amount');
                    $trend[] = [
                        'month' => $date->format('Y-m'),
                        'label' => $date->format('M Y'),
                        'revenue' => round($revenue, 2),
                    ];
                }
                break;
        }

        return $trend;
    }

    private function getRevenueByVertical()
    {
        return DB::table('bookings')
            ->join('listings', 'bookings.listing_id', '=', 'listings.id')
            ->join('verticals', 'listings.vertical_id', '=', 'verticals.id')
            ->where('bookings.status', 'completed')
            ->select('verticals.name', DB::raw('SUM(bookings.total_amount) as revenue'))
            ->groupBy('verticals.name')
            ->orderBy('revenue', 'desc')
            ->get()
            ->map(function ($item) {
                $item->revenue = round($item->revenue, 2);
                return $item;
            });
    }

    private function getTopListingsByRevenue()
    {
        return Listing::select('listings.id', 'listings.title', 'listings.price')
            ->join('bookings', 'listings.id', '=', 'bookings.listing_id')
            ->where('bookings.status', 'completed')
            ->groupBy('listings.id', 'listings.title', 'listings.price')
            ->selectRaw('SUM(bookings.total_amount) as total_revenue')
            ->selectRaw('COUNT(bookings.id) as total_bookings')
            ->orderBy('total_revenue', 'desc')
            ->limit(10)
            ->get()
            ->map(function ($listing) {
                $listing->total_revenue = round($listing->total_revenue, 2);
                return $listing;
            });
    }

    private function getUserGrowthTrend($period)
    {
        $trend = [];

        for ($i = 11; $i >= 0; $i--) {
            $date = now()->subMonths($i);
            $count = User::whereMonth('created_at', $date->month)
                ->whereYear('created_at', $date->year)
                ->count();
            $trend[] = [
                'month' => $date->format('Y-m'),
                'label' => $date->format('M Y'),
                'new_users' => $count,
            ];
        }

        return $trend;
    }

    private function calculateCancellationRate()
    {
        $total = Booking::whereIn('status', ['completed', 'cancelled'])->count();
        $cancelled = Booking::where('status', 'cancelled')->count();

        return $total > 0 ? round(($cancelled / $total) * 100, 2) : 0;
    }

    private function getBookingTrend($period)
    {
        $trend = [];

        for ($i = 11; $i >= 0; $i--) {
            $date = now()->subMonths($i);
            $count = Booking::whereMonth('created_at', $date->month)
                ->whereYear('created_at', $date->year)
                ->count();
            $trend[] = [
                'month' => $date->format('Y-m'),
                'label' => $date->format('M Y'),
                'bookings' => $count,
            ];
        }

        return $trend;
    }

    private function getBookingsByVertical()
    {
        return DB::table('bookings')
            ->join('listings', 'bookings.listing_id', '=', 'listings.id')
            ->join('verticals', 'listings.vertical_id', '=', 'verticals.id')
            ->select('verticals.name', DB::raw('COUNT(bookings.id) as count'))
            ->groupBy('verticals.name')
            ->orderBy('count', 'desc')
            ->get();
    }
}
