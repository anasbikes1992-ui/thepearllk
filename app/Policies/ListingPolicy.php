<?php

namespace App\Policies;

use App\Models\Listing;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class ListingPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether any authenticated user can view a listing index.
     * Admins see all; providers see own; customers see active.
     */
    public function viewAny(?User $user): bool
    {
        // Public access — guests can browse listings
        return true;
    }

    /**
     * Determine whether the user can view the specific listing.
     * All authenticated users and guests can view active listings.
     * Providers can view their own inactive listings.
     * Admins can view any listing.
     */
    public function view(?User $user, Listing $listing): bool
    {
        if ($listing->status === 'active') {
            return true;
        }

        if ($user === null) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        // Providers can view their own listings regardless of status
        return $user->isProvider() && $user->id === $listing->user_id;
    }

    /**
     * Determine whether the user can create listings.
     * Only providers and admins can create listings.
     */
    public function create(User $user): bool
    {
        return $user->isProvider() || $user->isAdmin();
    }

    /**
     * Determine whether the user can update the listing.
     * Admins can update any listing; providers can only update their own.
     */
    public function update(User $user, Listing $listing): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->isProvider() && $user->id === $listing->user_id;
    }

    /**
     * Determine whether the user can delete the listing.
     * Admins can delete any listing; providers can only delete their own.
     */
    public function delete(User $user, Listing $listing): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->isProvider() && $user->id === $listing->user_id;
    }

    /**
     * Determine whether the user can restore the listing.
     * Admins and the owning provider can restore their own listings.
     */
    public function restore(User $user, Listing $listing): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->isProvider() && $user->id === $listing->user_id;
    }

    /**
     * Determine whether the user can permanently delete the listing.
     * Only admins can hard-delete listings.
     */
    public function forceDelete(User $user, Listing $listing): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can approve the listing.
     * Only admins can approve/reject listings.
     */
    public function approve(User $user, Listing $listing): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can reject the listing.
     */
    public function reject(User $user, Listing $listing): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can suspend the listing.
     */
    public function suspend(User $user, Listing $listing): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can reactivate a suspended listing.
     */
    public function reactivate(User $user, Listing $listing): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can toggle the featured flag on the listing.
     * Only admins can feature/unfeature listings.
     */
    public function feature(User $user, Listing $listing): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can upload media for the listing.
     * Admins and the owning provider can upload media.
     */
    public function uploadMedia(User $user, Listing $listing): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->isProvider() && $user->id === $listing->user_id;
    }

    /**
     * Determine whether the user can view listing statistics.
     * Admins and the owning provider can view statistics.
     */
    public function viewStatistics(User $user, Listing $listing): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->isProvider() && $user->id === $listing->user_id;
    }
}
