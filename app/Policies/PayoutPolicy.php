<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Payout;
use Illuminate\Auth\Access\HandlesAuthorization;

class PayoutPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isProvider();
    }

    public function view(User $user, Payout $payout): bool
    {
        return $user->isAdmin() || $user->id === $payout->provider_id;
    }

    public function approve(User $user, Payout $payout): bool
    {
        return $user->isAdmin();
    }

    public function reject(User $user, Payout $payout): bool
    {
        return $user->isAdmin();
    }

    public function process(User $user, Payout $payout): bool
    {
        return $user->isAdmin();
    }

    public function requestPayout(User $user): bool
    {
        return $user->isProvider();
    }
}
