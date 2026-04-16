<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\v1\AuthController;
use App\Http\Controllers\Api\v1\StaysController;
use App\Http\Controllers\Api\v1\VehiclesController;
use App\Http\Controllers\Api\v1\TaxiController;
use App\Http\Controllers\Api\v1\EventsController;
use App\Http\Controllers\Api\v1\PropertiesController;
use App\Http\Controllers\Api\v1\ExperiencesController;
use App\Http\Controllers\Api\v1\SocialController;
use App\Http\Controllers\Api\v1\SmeController;
use App\Http\Controllers\Api\v1\ReviewsController;
use App\Http\Controllers\Api\v1\WalletController;
use App\Http\Controllers\Api\v1\SubscriptionsController;
use App\Http\Controllers\Api\v1\NotificationsController;
use App\Http\Controllers\Provider\ProviderBookingController;
use App\Http\Controllers\Provider\ProviderDashboardController;
use App\Http\Controllers\Provider\ProviderEarningsController;
use App\Http\Controllers\Provider\ProviderListingController;
use App\Http\Controllers\Provider\ProviderReviewController;
use App\Http\Controllers\Admin\AdminAnalyticsController;
use App\Http\Controllers\Admin\AdminBookingsController;
use App\Http\Controllers\Admin\AdminListingsController;
use App\Http\Controllers\Admin\AdminPayoutsController;
use App\Http\Controllers\Admin\AdminReviewsController;
use App\Http\Controllers\Admin\AdminSettingsController;
use App\Http\Controllers\Admin\AdminUsersController;

/*
|--------------------------------------------------------------------------
| API Routes - Public API v1
|--------------------------------------------------------------------------
*/

// Public routes (no auth required)
Route::prefix('v1')->middleware('throttle:api')->group(function () {
    // Authentication (stricter rate limit)
    Route::middleware('throttle:auth')->group(function () {
        Route::post('/register', [AuthController::class, 'register']);
        Route::post('/login', [AuthController::class, 'login']);
        Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
        Route::post('/reset-password', [AuthController::class, 'resetPassword']);
    });

    // Browse listings (public access)
    Route::get('/stays', [StaysController::class, 'index']);
    Route::get('/stays/{id}', [StaysController::class, 'show']);
    
    Route::get('/vehicles', [VehiclesController::class, 'index']);
    Route::get('/vehicles/{id}', [VehiclesController::class, 'show']);
    
    Route::get('/events', [EventsController::class, 'index']);
    Route::get('/events/{id}', [EventsController::class, 'show']);
    
    Route::get('/properties', [PropertiesController::class, 'index']);
    Route::get('/properties/{id}', [PropertiesController::class, 'show']);
    
    Route::get('/experiences', [ExperiencesController::class, 'index']);
    Route::get('/experiences/{id}', [ExperiencesController::class, 'show']);
    
    Route::get('/sme', [SmeController::class, 'index']);
    Route::get('/sme/{id}', [SmeController::class, 'show']);
    Route::get('/sme/{id}/products', [SmeController::class, 'products']);
});

// Protected routes (auth required)
Route::prefix('v1')->middleware(['auth:sanctum', 'throttle:api'])->group(function () {
    // Auth
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/refresh-token', [AuthController::class, 'refreshToken']);
    Route::post('/email/verify', [AuthController::class, 'sendEmailVerification']);
    Route::post('/email/verify/{id}/{hash}', [AuthController::class, 'verifyEmail']);

    // Stays
    Route::post('/stays/{id}/book', [StaysController::class, 'book']);
    Route::get('/my-stays-bookings', [StaysController::class, 'myBookings']);

    // Vehicles
    Route::post('/vehicles/{id}/test-drive', [VehiclesController::class, 'bookTestDrive']);
    Route::post('/vehicles/{id}/offer', [VehiclesController::class, 'makeOffer']);
    Route::get('/my-vehicle-bookings', [VehiclesController::class, 'myBookings']);

    // Taxi
    Route::post('/taxi/request', [TaxiController::class, 'requestRide']);
    Route::get('/taxi/rides/{id}', [TaxiController::class, 'showRide']);
    Route::post('/taxi/rides/{id}/cancel', [TaxiController::class, 'cancelRide']);
    Route::post('/taxi/rides/{id}/rate', [TaxiController::class, 'rateRide']);
    Route::get('/my-taxi-rides', [TaxiController::class, 'myRides']);

    // Events
    Route::post('/events/{id}/buy-ticket', [EventsController::class, 'buyTicket']);
    Route::get('/my-event-tickets', [EventsController::class, 'myTickets']);

    // Properties
    Route::post('/properties/{id}/inquiry', [PropertiesController::class, 'sendInquiry']);
    Route::get('/my-property-inquiries', [PropertiesController::class, 'myInquiries']);

    // Experiences
    Route::post('/experiences/{id}/book', [ExperiencesController::class, 'book']);
    Route::get('/my-experience-bookings', [ExperiencesController::class, 'myBookings']);

    // Social
    Route::get('/social/feed', [SocialController::class, 'feed']);
    Route::post('/social/posts', [SocialController::class, 'createPost']);
    Route::post('/social/posts/{id}/like', [SocialController::class, 'likePost']);
    Route::post('/social/posts/{id}/comment', [SocialController::class, 'commentPost']);
    Route::get('/social/conversations', [SocialController::class, 'myConversations']);
    Route::post('/social/conversations/{id}/message', [SocialController::class, 'sendMessage']);

    // SME
    Route::post('/sme/{id}/contact', [SmeController::class, 'contactBusiness']);

    // Reviews
    Route::post('/reviews', [ReviewsController::class, 'store']);
    Route::get('/my-reviews', [ReviewsController::class, 'myReviews']);

    // Wallet (financial rate limit)
    Route::get('/wallet', [WalletController::class, 'show']);
    Route::middleware('throttle:financial')->group(function () {
        Route::post('/wallet/top-up', [WalletController::class, 'topUp']);
        Route::post('/wallet/withdraw', [WalletController::class, 'withdraw']);
        Route::post('/wallet/transfer', [WalletController::class, 'transfer']);
    });

    // Notifications
    Route::get('/notifications', [NotificationsController::class, 'index']);
    Route::get('/notifications/unread-count', [NotificationsController::class, 'unreadCount']);
    Route::post('/notifications/{id}/read', [NotificationsController::class, 'markAsRead']);
    Route::post('/notifications/read-all', [NotificationsController::class, 'markAllAsRead']);
    Route::delete('/notifications/{id}', [NotificationsController::class, 'destroy']);

    // Subscriptions
    Route::get('/subscriptions', [SubscriptionsController::class, 'index']);
    Route::post('/subscriptions', [SubscriptionsController::class, 'subscribe']);
    Route::post('/subscriptions/{id}/cancel', [SubscriptionsController::class, 'cancel']);
    Route::post('/subscriptions/{id}/renew', [SubscriptionsController::class, 'renew']);

    // Provider
    Route::prefix('provider')->middleware(['can:provider-access', 'throttle:api'])->group(function () {
        Route::get('/listings', [ProviderListingController::class, 'index']);
        Route::post('/listings', [ProviderListingController::class, 'store']);
        Route::get('/listings/{id}', [ProviderListingController::class, 'show']);
        Route::put('/listings/{id}', [ProviderListingController::class, 'update']);
        Route::delete('/listings/{id}', [ProviderListingController::class, 'destroy']);
        Route::get('/listings/{id}/statistics', [ProviderListingController::class, 'statistics']);

        Route::get('/bookings', [ProviderBookingController::class, 'index']);
        Route::get('/bookings/{id}', [ProviderBookingController::class, 'show']);
        Route::post('/bookings/{id}/accept', [ProviderBookingController::class, 'accept']);
        Route::post('/bookings/{id}/reject', [ProviderBookingController::class, 'reject']);
        Route::post('/bookings/{id}/complete', [ProviderBookingController::class, 'complete']);
        Route::get('/bookings/calendar', [ProviderBookingController::class, 'calendar']);

        Route::get('/earnings', [ProviderEarningsController::class, 'index']);
        Route::get('/earnings/transactions', [ProviderEarningsController::class, 'transactions']);
        Route::get('/earnings/payouts', [ProviderEarningsController::class, 'payouts']);
        Route::post('/earnings/request-payout', [ProviderEarningsController::class, 'requestPayout']);
        Route::get('/earnings/analytics', [ProviderEarningsController::class, 'analytics']);

        Route::get('/dashboard', [ProviderDashboardController::class, 'index']);
        Route::get('/dashboard/recent-bookings', [ProviderDashboardController::class, 'recentBookings']);
        Route::get('/dashboard/recent-reviews', [ProviderDashboardController::class, 'recentReviews']);
        Route::get('/dashboard/performance', [ProviderDashboardController::class, 'performanceMetrics']);
        Route::get('/dashboard/charts/earnings', [ProviderDashboardController::class, 'revenueChart']);

        Route::get('/reviews', [ProviderReviewController::class, 'index']);
        Route::get('/reviews/{id}', [ProviderReviewController::class, 'show']);
        Route::post('/reviews/{id}/respond', [ProviderReviewController::class, 'respond']);
        Route::get('/reviews/statistics', [ProviderReviewController::class, 'statistics']);
    });

    // Admin
    Route::prefix('admin')->middleware(['can:admin-access', 'throttle:admin'])->group(function () {
        Route::get('/users', [AdminUsersController::class, 'index']);
        Route::get('/users/{id}', [AdminUsersController::class, 'show']);
        Route::put('/users/{id}', [AdminUsersController::class, 'update']);
        Route::post('/users/{id}/suspend', [AdminUsersController::class, 'suspend']);
        Route::post('/users/{id}/unsuspend', [AdminUsersController::class, 'activate']);
        Route::post('/users/{id}/ban', [AdminUsersController::class, 'ban']);
        Route::post('/users/{id}/verify-email', [AdminUsersController::class, 'verifyEmail']);
        Route::delete('/users/{id}', [AdminUsersController::class, 'destroy']);

        Route::get('/listings', [AdminListingsController::class, 'index']);
        Route::get('/listings/{id}', [AdminListingsController::class, 'show']);
        Route::post('/listings/{id}/approve', [AdminListingsController::class, 'approve']);
        Route::post('/listings/{id}/reject', [AdminListingsController::class, 'reject']);
        Route::post('/listings/{id}/suspend', [AdminListingsController::class, 'suspend']);
        Route::post('/listings/{id}/reactivate', [AdminListingsController::class, 'activate']);
        Route::delete('/listings/{id}', [AdminListingsController::class, 'destroy']);

        Route::get('/bookings', [AdminBookingsController::class, 'index']);
        Route::get('/bookings/{id}', [AdminBookingsController::class, 'show']);
        Route::post('/bookings/{id}/cancel', [AdminBookingsController::class, 'cancel']);
        Route::post('/bookings/{id}/resolve-dispute', [AdminBookingsController::class, 'resolveDispute']);
        Route::get('/bookings/statistics', [AdminBookingsController::class, 'statistics']);

        Route::get('/reviews', [AdminReviewsController::class, 'index']);
        Route::get('/reviews/{id}', [AdminReviewsController::class, 'show']);
        Route::post('/reviews/{id}/flag', [AdminReviewsController::class, 'flag']);
        Route::post('/reviews/{id}/unflag', [AdminReviewsController::class, 'unflag']);
        Route::delete('/reviews/{id}', [AdminReviewsController::class, 'destroy']);
        Route::get('/reviews/statistics', [AdminReviewsController::class, 'statistics']);

        Route::get('/payouts', [AdminPayoutsController::class, 'index']);
        Route::get('/payouts/{id}', [AdminPayoutsController::class, 'show']);
        Route::post('/payouts/{id}/approve', [AdminPayoutsController::class, 'approve']);
        Route::post('/payouts/{id}/reject', [AdminPayoutsController::class, 'reject']);
        Route::post('/payouts/{id}/process', [AdminPayoutsController::class, 'process']);
        Route::post('/payouts/{id}/complete', [AdminPayoutsController::class, 'complete']);
        Route::get('/payouts/statistics', [AdminPayoutsController::class, 'statistics']);

        Route::get('/analytics/overview', [AdminAnalyticsController::class, 'overview']);
        Route::get('/analytics/revenue', [AdminAnalyticsController::class, 'revenue']);
        Route::get('/analytics/users', [AdminAnalyticsController::class, 'users']);
        Route::get('/analytics/bookings', [AdminAnalyticsController::class, 'bookings']);
        Route::get('/analytics/export', [AdminAnalyticsController::class, 'export']);

        Route::get('/settings', [AdminSettingsController::class, 'index']);
        Route::get('/settings/{key}', [AdminSettingsController::class, 'show']);
        Route::put('/settings', [AdminSettingsController::class, 'update']);
        Route::post('/settings/reset', [AdminSettingsController::class, 'reset']);
    });
});
