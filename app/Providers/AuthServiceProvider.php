<?php

namespace App\Providers;

use Illuminate\Support\Facades\Gate;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * Application policy mappings
     */
    protected $policies = [
        \App\Models\TaxiRide::class => \App\Policies\TaxiRidePolicy::class,
        \App\Models\StaysBooking::class => \App\Policies\StaysBookingPolicy::class,
        \App\Models\User::class => \App\Policies\UserPolicy::class,
        \App\Models\Listing::class => \App\Policies\ListingPolicy::class,
        \App\Models\Booking::class => \App\Policies\BookingPolicy::class,
        \App\Models\Review::class => \App\Policies\ReviewPolicy::class,
        \App\Models\Payout::class => \App\Policies\PayoutPolicy::class,
        \App\Models\KycVerification::class => \App\Policies\KycVerificationPolicy::class,
    ];

    /**
     * Register any authentication / authorization services
     */
    public function boot(): void
    {
        // Define global gates
        Gate::define('admin-access', function ($user) {
            return $user->role === 'admin';
        });

        Gate::define('provider-access', function ($user) {
            return in_array($user->role, ['provider', 'admin'], true);
        });

        Gate::define('god-view', function ($user) {
            return $user->role === 'admin';
        });
    }
}
