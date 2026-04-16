<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class BookingPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any bookings.
     * - Admins see all bookings.
     * - Providers see bookings for their listings.
     * - Customers see their own bookings.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isProvider() || $user->isCustomer();
    }

    /**
     * Determine whether the user can view a specific booking.
     * - Admins can view any booking.
     * - The booking's customer can view it.
     * - The provider who owns the listing can view it.
     */
    public function view(User $user, Booking $booking): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        // Customer who made the booking
        if ($user->id === $booking->user_id) {
            return true;
        }

        // Provider who owns the listing
        return $booking->listing && $user->id === $booking->listing->user_id;
    }

    /**
     * Determine whether the user can create a booking.
     * Only customers can create bookings.
     */
    public function create(User $user): bool
    {
        return $user->isCustomer();
    }

    /**
     * Determine whether the user can update a booking.
     * Only admins can freely update bookings.
     */
    public function update(User $user, Booking $booking): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can cancel the booking.
     * - Admins can cancel any booking.
     * - Customers can cancel their own pending or confirmed bookings.
     * - Providers can "reject" (cancel) pending bookings for their listings.
     */
    public function cancel(User $user, Booking $booking): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        $cancellableStatuses = ['pending', 'confirmed'];

        // Customer can cancel own booking if still cancellable
        if ($user->id === $booking->user_id) {
            return in_array($booking->status, $cancellableStatuses, true);
        }

        // Provider can reject (cancel) pending bookings for their listing
        if ($booking->listing && $user->id === $booking->listing->user_id) {
            return $booking->status === 'pending';
        }

        return false;
    }

    /**
     * Determine whether the user can accept (confirm) the booking.
     * Only the provider who owns the listing can accept.
     */
    public function accept(User $user, Booking $booking): bool
    {
        if (!$booking->listing) {
            return false;
        }

        return $user->id === $booking->listing->user_id
            && $booking->status === 'pending';
    }

    /**
     * Determine whether the user can reject the booking.
     * Only the provider who owns the listing can reject.
     */
    public function reject(User $user, Booking $booking): bool
    {
        if (!$booking->listing) {
            return false;
        }

        return $user->id === $booking->listing->user_id
            && $booking->status === 'pending';
    }

    /**
     * Determine whether the user can mark the booking as complete.
     * Only the provider who owns the listing can complete a confirmed booking.
     */
    public function complete(User $user, Booking $booking): bool
    {
        if (!$booking->listing) {
            return false;
        }

        return $user->id === $booking->listing->user_id
            && $booking->status === 'confirmed';
    }

    /**
     * Determine whether the user can dispute the booking.
     * - Admins can dispute any booking.
     * - Customers can dispute their own completed bookings.
     */
    public function dispute(User $user, Booking $booking): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->id === $booking->user_id
            && $booking->status === 'completed';
    }

    /**
     * Determine whether the user can resolve a disputed booking.
     * Only admins can resolve disputes.
     */
    public function resolveDispute(User $user, Booking $booking): bool
    {
        return $user->isAdmin() && $booking->status === 'disputed';
    }

    /**
     * Determine whether the user can request a refund for the booking.
     * Only admins can issue refunds.
     */
    public function refund(User $user, Booking $booking): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can delete the booking.
     * Only admins can delete bookings.
     */
    public function delete(User $user, Booking $booking): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can restore a deleted booking.
     */
    public function restore(User $user, Booking $booking): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can permanently delete the booking.
     */
    public function forceDelete(User $user, Booking $booking): bool
    {
        return $user->isAdmin();
    }
}
