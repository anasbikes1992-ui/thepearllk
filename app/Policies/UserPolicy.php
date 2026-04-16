<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class UserPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any users.
     * Only admins can list all users.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can view the target user.
     * Admins can view anyone; users can view themselves.
     */
    public function view(User $user, User $target): bool
    {
        return $user->isAdmin() || $user->id === $target->id;
    }

    /**
     * Determine whether the user can update the target user.
     * Admins can update anyone; users can update themselves.
     */
    public function update(User $user, User $target): bool
    {
        return $user->isAdmin() || $user->id === $target->id;
    }

    /**
     * Determine whether the user can delete the target user.
     * Only admins can delete users, and they cannot delete themselves.
     */
    public function delete(User $user, User $target): bool
    {
        if (!$user->isAdmin()) {
            return false;
        }

        // Admins cannot delete themselves
        return $user->id !== $target->id;
    }

    /**
     * Determine whether the user can suspend the target user.
     * Only admins can suspend; cannot suspend self or another admin.
     */
    public function suspend(User $user, User $target): bool
    {
        if (!$user->isAdmin()) {
            return false;
        }

        // Cannot suspend self
        if ($user->id === $target->id) {
            return false;
        }

        // Cannot suspend another admin
        return !$target->isAdmin();
    }

    /**
     * Determine whether the user can unsuspend the target user.
     * Only admins can unsuspend.
     */
    public function unsuspend(User $user, User $target): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can ban the target user.
     * Only admins can ban; cannot ban self or another admin.
     */
    public function ban(User $user, User $target): bool
    {
        if (!$user->isAdmin()) {
            return false;
        }

        // Cannot ban self
        if ($user->id === $target->id) {
            return false;
        }

        // Cannot ban another admin
        return !$target->isAdmin();
    }

    /**
     * Determine whether the user can verify the target user's email.
     * Only admins can manually verify emails.
     */
    public function verifyEmail(User $user, User $target): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can restore the target user.
     */
    public function restore(User $user, User $target): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can permanently delete the target user.
     * Only admins; cannot delete super-admins.
     */
    public function forceDelete(User $user, User $target): bool
    {
        if (!$user->isAdmin()) {
            return false;
        }

        return $user->id !== $target->id && !$target->isAdmin();
    }
}
