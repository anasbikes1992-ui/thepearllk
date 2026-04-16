<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AdminUsersController extends Controller
{
    /**
     * Get all users with filters
     */
    public function index(Request $request)
    {
        $query = User::query()->with(['provider_profile', 'customer_profile']);

        // Filter by role
        if ($request->has('role')) {
            $query->where('role', $request->role);
        }

        // Filter by status
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        // Filter by verification
        if ($request->has('verified')) {
            if ($request->verified === 'true' || $request->verified === '1') {
                $query->whereNotNull('email_verified_at');
            } else {
                $query->whereNull('email_verified_at');
            }
        }

        // Search
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        // Sort
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);

        $users = $query->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $users,
            'stats' => [
                'total' => User::count(),
                'customers' => User::where('role', 'customer')->count(),
                'providers' => User::where('role', 'provider')->count(),
                'admins' => User::where('role', 'admin')->count(),
                'active' => User::where('status', 'active')->count(),
                'suspended' => User::where('status', 'suspended')->count(),
                'verified' => User::whereNotNull('email_verified_at')->count(),
            ],
        ]);
    }

    /**
     * Get single user
     */
    public function show($id)
    {
        $user = User::with([
            'provider_profile',
            'customer_profile',
            'listings',
            'bookings',
            'reviews',
            'payouts',
        ])->findOrFail($id);

        // Additional statistics for this user
        $stats = [
            'total_bookings' => $user->bookings()->count(),
            'completed_bookings' => $user->bookings()->where('status', 'completed')->count(),
            'total_listings' => $user->listings()->count(),
            'active_listings' => $user->listings()->where('status', 'active')->count(),
            'total_reviews_given' => $user->reviews()->count(),
            'total_reviews_received' => $user->role === 'provider' 
                ? \App\Models\Review::whereIn('listing_id', $user->listings()->pluck('id'))->count() 
                : 0,
            'average_rating' => $user->role === 'provider'
                ? round(\App\Models\Review::whereIn('listing_id', $user->listings()->pluck('id'))->avg('rating'), 2)
                : 0,
        ];

        return response()->json([
            'success' => true,
            'data' => $user,
            'stats' => $stats,
        ]);
    }

    /**
     * Update user
     */
    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'email' => ['sometimes', 'email', Rule::unique('users')->ignore($user->id)],
            'phone' => ['sometimes', 'string', Rule::unique('users')->ignore($user->id)],
            'role' => ['sometimes', Rule::in(['customer', 'provider', 'admin'])],
            'status' => ['sometimes', Rule::in(['active', 'suspended', 'banned'])],
            'language' => 'sometimes|string|max:10',
        ]);

        $user->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'User updated successfully',
            'data' => $user->fresh(['provider_profile', 'customer_profile']),
        ]);
    }

    /**
     * Suspend user
     */
    public function suspend(Request $request, $id)
    {
        $validated = $request->validate([
            'reason' => 'required|string|max:500',
        ]);

        $user = User::findOrFail($id);

        if ($user->role === 'admin') {
            return response()->json([
                'success' => false,
                'message' => 'Cannot suspend admin users',
            ], 403);
        }

        $user->update([
            'status' => 'suspended',
            'suspension_reason' => $validated['reason'],
            'suspended_at' => now(),
        ]);

        // Notify user
        $user->notify(new \App\Notifications\AccountSuspended($validated['reason']));

        // If provider, suspend all their listings
        if ($user->role === 'provider') {
            $user->listings()->update(['status' => 'suspended']);
        }

        return response()->json([
            'success' => true,
            'message' => 'User suspended successfully',
            'data' => $user,
        ]);
    }

    /**
     * Activate user
     */
    public function activate($id)
    {
        $user = User::findOrFail($id);

        $user->update([
            'status' => 'active',
            'suspension_reason' => null,
            'suspended_at' => null,
        ]);

        // Notify user
        $user->notify(new \App\Notifications\AccountActivated());

        return response()->json([
            'success' => true,
            'message' => 'User activated successfully',
            'data' => $user,
        ]);
    }

    /**
     * Ban user
     */
    public function ban(Request $request, $id)
    {
        $validated = $request->validate([
            'reason' => 'required|string|max:500',
        ]);

        $user = User::findOrFail($id);

        if ($user->role === 'admin') {
            return response()->json([
                'success' => false,
                'message' => 'Cannot ban admin users',
            ], 403);
        }

        $user->update([
            'status' => 'banned',
            'ban_reason' => $validated['reason'],
            'banned_at' => now(),
        ]);

        // Revoke all tokens
        $user->tokens()->delete();

        // If provider, ban all their listings
        if ($user->role === 'provider') {
            $user->listings()->update(['status' => 'suspended']);
        }

        // Cancel all active bookings
        $user->bookings()->whereIn('status', ['pending', 'confirmed'])->update([
            'status' => 'cancelled',
            'cancellation_reason' => 'User account banned',
            'cancelled_at' => now(),
            'cancelled_by' => 'admin',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'User banned successfully',
            'data' => $user,
        ]);
    }

    /**
     * Verify email
     */
    public function verifyEmail($id)
    {
        $user = User::findOrFail($id);

        $user->update([
            'email_verified_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Email verified successfully',
            'data' => $user,
        ]);
    }

    /**
     * Reset password
     */
    public function resetPassword(Request $request, $id)
    {
        $validated = $request->validate([
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user = User::findOrFail($id);

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        // Revoke all existing tokens
        $user->tokens()->delete();

        // Notify user
        $user->notify(new \App\Notifications\PasswordResetByAdmin());

        return response()->json([
            'success' => true,
            'message' => 'Password reset successfully',
        ]);
    }

    /**
     * Delete user
     */
    public function destroy($id)
    {
        $user = User::findOrFail($id);

        if ($user->role === 'admin') {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete admin users',
            ], 403);
        }

        // Check for active bookings
        $activeBookings = $user->bookings()
            ->whereIn('status', ['pending', 'confirmed'])
            ->count();

        if ($activeBookings > 0) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete user with active bookings',
            ], 400);
        }

        // Soft delete
        $user->delete();

        return response()->json([
            'success' => true,
            'message' => 'User deleted successfully',
        ]);
    }

    /**
     * Get user activity log
     */
    public function activityLog($id)
    {
        $user = User::findOrFail($id);

        // This would typically come from an activity log table
        // For now, return recent bookings and reviews
        $activities = [
            'bookings' => $user->bookings()->with('listing')->latest()->limit(10)->get(),
            'reviews' => $user->reviews()->with('listing')->latest()->limit(10)->get(),
            'listings' => $user->role === 'provider' 
                ? $user->listings()->latest()->limit(10)->get() 
                : [],
        ];

        return response()->json([
            'success' => true,
            'data' => $activities,
        ]);
    }
}
