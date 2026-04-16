<?php

namespace App\Policies;

use App\Models\StaysBooking;
use App\Models\User;

class StaysBookingPolicy
{
    public function view(User $user, StaysBooking $booking): bool
    {
        return $user->id === $booking->customer_id || 
               $user->id === $booking->provider_id;
    }

    public function cancel(User $user, StaysBooking $booking): bool
    {
        if ($user->id !== $booking->customer_id) {
            return false;
        }

        return in_array($booking->status, ['pending', 'confirmed']);
    }

    public function confirm(User $user, StaysBooking $booking): bool
    {
        return $user->id === $booking->provider_id && 
               $booking->status === 'pending';
    }
}
