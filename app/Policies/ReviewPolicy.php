<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Review;
use Illuminate\Auth\Access\HandlesAuthorization;

class ReviewPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return true; // Everyone can browse reviews
    }

    public function view(User $user, Review $review): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true; // Any authenticated user
    }

    public function update(User $user, Review $review): bool
    {
        return $user->id === $review->reviewer_id;
    }

    public function delete(User $user, Review $review): bool
    {
        return $user->isAdmin() || $user->id === $review->reviewer_id;
    }

    public function flag(User $user, Review $review): bool
    {
        return $user->isAdmin();
    }

    public function respond(User $user, Review $review): bool
    {
        return $user->isAdmin() || $user->id === $review->reviewee_id;
    }
}
