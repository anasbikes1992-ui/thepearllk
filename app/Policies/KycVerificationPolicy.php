<?php

namespace App\Policies;

use App\Models\User;
use App\Models\KycVerification;
use Illuminate\Auth\Access\HandlesAuthorization;

class KycVerificationPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, KycVerification $kyc): bool
    {
        return $user->isAdmin() || $user->id === $kyc->user_id;
    }

    public function create(User $user): bool
    {
        return $user->isProvider();
    }

    public function approve(User $user, KycVerification $kyc): bool
    {
        return $user->isAdmin();
    }

    public function reject(User $user, KycVerification $kyc): bool
    {
        return $user->isAdmin();
    }
}
