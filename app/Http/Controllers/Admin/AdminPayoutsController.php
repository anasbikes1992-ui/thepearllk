<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payout;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminPayoutsController extends Controller
{
    /**
     * Get all payouts with filters
     */
    public function index(Request $request)
    {
        $query = Payout::with(['user']);

        // Filter by status
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        // Filter by date range
        if ($request->has('start_date')) {
            $query->where('created_at', '>=', $request->start_date);
        }
        if ($request->has('end_date')) {
            $query->where('created_at', '<=', $request->end_date);
        }

        // Filter by provider
        if ($request->has('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        // Search
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('payout_reference', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($uq) use ($search) {
                        $uq->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        // Sort
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);

        $payouts = $query->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $payouts,
            'stats' => [
                'total' => Payout::count(),
                'pending' => Payout::where('status', 'pending')->count(),
                'approved' => Payout::where('status', 'approved')->count(),
                'processing' => Payout::where('status', 'processing')->count(),
                'completed' => Payout::where('status', 'completed')->count(),
                'rejected' => Payout::where('status', 'rejected')->count(),
                'total_amount' => Payout::whereIn('status', ['approved', 'processing', 'completed'])->sum('amount'),
            ],
        ]);
    }

    /**
     * Get pending payouts
     */
    public function pending(Request $request)
    {
        $payouts = Payout::where('status', 'pending')
            ->with(['user'])
            ->orderBy('created_at', 'asc') // FIFO queue
            ->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $payouts,
        ]);
    }

    /**
     * Get single payout
     */
    public function show($id)
    {
        $payout = Payout::with(['user'])->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $payout,
        ]);
    }

    /**
     * Approve payout
     */
    public function approve($id)
    {
        $payout = Payout::findOrFail($id);

        if ($payout->status !== 'pending') {
            return response()->json([
                'success' => false,
                'message' => 'Only pending payouts can be approved',
            ], 400);
        }

        $payout->update([
            'status' => 'approved',
            'approved_at' => now(),
            'approved_by' => auth()->id(),
        ]);

        // Notify provider
        $payout->user->notify(new \App\Notifications\PayoutApproved($payout));

        return response()->json([
            'success' => true,
            'message' => 'Payout approved successfully',
            'data' => $payout->fresh('user'),
        ]);
    }

    /**
     * Reject payout
     */
    public function reject(Request $request, $id)
    {
        $validated = $request->validate([
            'reason' => 'required|string|max:500',
        ]);

        $payout = Payout::findOrFail($id);

        if ($payout->status !== 'pending') {
            return response()->json([
                'success' => false,
                'message' => 'Only pending payouts can be rejected',
            ], 400);
        }

        $payout->update([
            'status' => 'rejected',
            'rejection_reason' => $validated['reason'],
            'rejected_at' => now(),
            'rejected_by' => auth()->id(),
        ]);

        // Notify provider
        $payout->user->notify(new \App\Notifications\PayoutRejected($payout, $validated['reason']));

        return response()->json([
            'success' => true,
            'message' => 'Payout rejected successfully',
            'data' => $payout->fresh('user'),
        ]);
    }

    /**
     * Process payout (mark as processing)
     */
    public function process($id)
    {
        $payout = Payout::findOrFail($id);

        if ($payout->status !== 'approved') {
            return response()->json([
                'success' => false,
                'message' => 'Only approved payouts can be processed',
            ], 400);
        }

        DB::beginTransaction();
        try {
            $payout->update([
                'status' => 'processing',
                'processing_started_at' => now(),
            ]);

            // TODO: Integrate with actual payment gateway
            // For now, we'll mark as processing
            
            DB::commit();

            // Notify provider
            $payout->user->notify(new \App\Notifications\PayoutProcessing($payout));

            return response()->json([
                'success' => true,
                'message' => 'Payout processing started',
                'data' => $payout->fresh('user'),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to process payout',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Complete payout
     */
    public function complete(Request $request, $id)
    {
        $validated = $request->validate([
            'transaction_id' => 'required|string',
        ]);

        $payout = Payout::findOrFail($id);

        if ($payout->status !== 'processing') {
            return response()->json([
                'success' => false,
                'message' => 'Only processing payouts can be completed',
            ], 400);
        }

        $payout->update([
            'status' => 'completed',
            'transaction_id' => $validated['transaction_id'],
            'completed_at' => now(),
        ]);

        // Notify provider
        $payout->user->notify(new \App\Notifications\PayoutCompleted($payout));

        return response()->json([
            'success' => true,
            'message' => 'Payout completed successfully',
            'data' => $payout->fresh('user'),
        ]);
    }

    /**
     * Get payout statistics
     */
    public function statistics(Request $request)
    {
        $period = $request->get('period', '30days'); // 7days, 30days, 12months

        $stats = [
            'overview' => [
                'total_payouts' => Payout::count(),
                'pending_count' => Payout::where('status', 'pending')->count(),
                'pending_amount' => Payout::where('status', 'pending')->sum('amount'),
                'processed_amount' => Payout::where('status', 'completed')->sum('amount'),
                'average_payout' => round(Payout::where('status', 'completed')->avg('amount'), 2),
            ],
            'by_status' => [
                'pending' => Payout::where('status', 'pending')->count(),
                'approved' => Payout::where('status', 'approved')->count(),
                'processing' => Payout::where('status', 'processing')->count(),
                'completed' => Payout::where('status', 'completed')->count(),
                'rejected' => Payout::where('status', 'rejected')->count(),
            ],
            'trend' => $this->getPayoutTrend($period),
            'top_providers' => $this->getTopProviders(),
        ];

        return response()->json([
            'success' => true,
            'data' => $stats,
        ]);
    }

    /**
     * Get payout trend
     */
    private function getPayoutTrend($period)
    {
        $trend = [];

        switch ($period) {
            case '7days':
                for ($i = 6; $i >= 0; $i--) {
                    $date = now()->subDays($i);
                    $count = Payout::whereDate('created_at', $date)->count();
                    $amount = Payout::whereDate('created_at', $date)
                        ->where('status', 'completed')
                        ->sum('amount');
                    $trend[] = [
                        'date' => $date->format('Y-m-d'),
                        'label' => $date->format('D'),
                        'payouts' => $count,
                        'amount' => round($amount, 2),
                    ];
                }
                break;

            case '30days':
                for ($i = 29; $i >= 0; $i--) {
                    $date = now()->subDays($i);
                    $count = Payout::whereDate('created_at', $date)->count();
                    $amount = Payout::whereDate('created_at', $date)
                        ->where('status', 'completed')
                        ->sum('amount');
                    $trend[] = [
                        'date' => $date->format('Y-m-d'),
                        'label' => $date->format('M d'),
                        'payouts' => $count,
                        'amount' => round($amount, 2),
                    ];
                }
                break;

            case '12months':
            default:
                for ($i = 11; $i >= 0; $i--) {
                    $date = now()->subMonths($i);
                    $count = Payout::whereMonth('created_at', $date->month)
                        ->whereYear('created_at', $date->year)
                        ->count();
                    $amount = Payout::whereMonth('created_at', $date->month)
                        ->whereYear('created_at', $date->year)
                        ->where('status', 'completed')
                        ->sum('amount');
                    $trend[] = [
                        'month' => $date->format('Y-m'),
                        'label' => $date->format('M Y'),
                        'payouts' => $count,
                        'amount' => round($amount, 2),
                    ];
                }
                break;
        }

        return $trend;
    }

    /**
     * Get top providers by payout volume
     */
    private function getTopProviders()
    {
        return User::select('users.id', 'users.name', 'users.email')
            ->join('payouts', 'users.id', '=', 'payouts.user_id')
            ->where('payouts.status', 'completed')
            ->groupBy('users.id', 'users.name', 'users.email')
            ->selectRaw('COUNT(payouts.id) as total_payouts')
            ->selectRaw('SUM(payouts.amount) as total_amount')
            ->orderBy('total_amount', 'desc')
            ->limit(10)
            ->get()
            ->map(function ($provider) {
                $provider->total_amount = round($provider->total_amount, 2);
                return $provider;
            });
    }
}
