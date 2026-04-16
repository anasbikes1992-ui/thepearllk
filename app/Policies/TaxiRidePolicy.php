<?php

namespace App\Policies;

use App\Models\TaxiRide;
use App\Models\User;

class TaxiRidePolicy
{
    public function view(User $user, TaxiRide $ride): bool
    {
        return $user->id === $ride->customer_id || $user->id === $ride->driver->user_id;
    }

    public function cancel(User $user, TaxiRide $ride): bool
    {
        if ($user->id !== $ride->customer_id) {
            return false;
        }

        return in_array($ride->status, ['requested', 'accepted']);
    }

    public function rate(User $user, TaxiRide $ride): bool
    {
        return $user->id === $ride->customer_id && 
               $ride->status === 'completed';
    }
}
