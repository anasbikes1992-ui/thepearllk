<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class AdminSettingsController extends Controller
{
    /**
     * Get all settings grouped by category
     */
    public function index()
    {
        $settings = Setting::all()->groupBy('category');

        return response()->json([
            'success' => true,
            'data' => $settings,
        ]);
    }

    /**
     * Get settings by category
     */
    public function byCategory($category)
    {
        $settings = Setting::where('category', $category)->get();

        return response()->json([
            'success' => true,
            'data' => $settings,
        ]);
    }

    /**
     * Get single setting
     */
    public function show($key)
    {
        $setting = Setting::where('key', $key)->firstOrFail();

        return response()->json([
            'success' => true,
            'data' => $setting,
        ]);
    }

    /**
     * Update settings
     */
    public function update(Request $request)
    {
        $validated = $request->validate([
            'settings' => 'required|array',
            'settings.*.key' => 'required|string',
            'settings.*.value' => 'required',
        ]);

        foreach ($validated['settings'] as $settingData) {
            Setting::updateOrCreate(
                ['key' => $settingData['key']],
                ['value' => $settingData['value']]
            );
        }

        // Clear settings cache
        Cache::forget('settings');

        return response()->json([
            'success' => true,
            'message' => 'Settings updated successfully',
        ]);
    }

    /**
     * Update general settings
     */
    public function updateGeneral(Request $request)
    {
        $validated = $request->validate([
            'site_name' => 'sometimes|string|max:255',
            'site_description' => 'sometimes|string|max:500',
            'site_logo' => 'sometimes|url',
            'site_favicon' => 'sometimes|url',
            'contact_email' => 'sometimes|email',
            'contact_phone' => 'sometimes|string|max:20',
            'default_language' => 'sometimes|string|in:en,ar,zh,es,fr,de,ja,pt',
            'timezone' => 'sometimes|string',
        ]);

        foreach ($validated as $key => $value) {
            Setting::updateOrCreate(
                ['key' => $key, 'category' => 'general'],
                ['value' => $value]
            );
        }

        Cache::forget('settings');

        return response()->json([
            'success' => true,
            'message' => 'General settings updated successfully',
        ]);
    }

    /**
     * Update payment settings
     */
    public function updatePayment(Request $request)
    {
        $validated = $request->validate([
            'stripe_enabled' => 'sometimes|boolean',
            'stripe_public_key' => 'sometimes|string',
            'stripe_secret_key' => 'sometimes|string',
            'paypal_enabled' => 'sometimes|boolean',
            'paypal_client_id' => 'sometimes|string',
            'paypal_secret' => 'sometimes|string',
            'commission_rate' => 'sometimes|numeric|min:0|max:100',
            'minimum_payout' => 'sometimes|numeric|min:0',
            'payout_schedule' => 'sometimes|string|in:daily,weekly,monthly',
        ]);

        foreach ($validated as $key => $value) {
            Setting::updateOrCreate(
                ['key' => $key, 'category' => 'payment'],
                ['value' => $value]
            );
        }

        Cache::forget('settings');

        return response()->json([
            'success' => true,
            'message' => 'Payment settings updated successfully',
        ]);
    }

    /**
     * Update feature settings
     */
    public function updateFeatures(Request $request)
    {
        $validated = $request->validate([
            'bookings_enabled' => 'sometimes|boolean',
            'reviews_enabled' => 'sometimes|boolean',
            'chat_enabled' => 'sometimes|boolean',
            'notifications_enabled' => 'sometimes|boolean',
            'email_notifications' => 'sometimes|boolean',
            'sms_notifications' => 'sometimes|boolean',
            'push_notifications' => 'sometimes|boolean',
            'maintenance_mode' => 'sometimes|boolean',
            'registration_enabled' => 'sometimes|boolean',
        ]);

        foreach ($validated as $key => $value) {
            Setting::updateOrCreate(
                ['key' => $key, 'category' => 'features'],
                ['value' => $value]
            );
        }

        Cache::forget('settings');

        return response()->json([
            'success' => true,
            'message' => 'Feature settings updated successfully',
        ]);
    }

    /**
     * Update security settings
     */
    public function updateSecurity(Request $request)
    {
        $validated = $request->validate([
            'require_email_verification' => 'sometimes|boolean',
            'require_phone_verification' => 'sometimes|boolean',
            'two_factor_enabled' => 'sometimes|boolean',
            'password_min_length' => 'sometimes|integer|min:6|max:32',
            'password_require_uppercase' => 'sometimes|boolean',
            'password_require_lowercase' => 'sometimes|boolean',
            'password_require_numbers' => 'sometimes|boolean',
            'password_require_symbols' => 'sometimes|boolean',
            'max_login_attempts' => 'sometimes|integer|min:3|max:10',
            'lockout_duration' => 'sometimes|integer|min:1|max:60', // minutes
        ]);

        foreach ($validated as $key => $value) {
            Setting::updateOrCreate(
                ['key' => $key, 'category' => 'security'],
                ['value' => $value]
            );
        }

        Cache::forget('settings');

        return response()->json([
            'success' => true,
            'message' => 'Security settings updated successfully',
        ]);
    }

    /**
     * Update API settings
     */
    public function updateApi(Request $request)
    {
        $validated = $request->validate([
            'api_rate_limit' => 'sometimes|integer|min:10|max:1000',
            'api_rate_limit_window' => 'sometimes|integer|min:1|max:60', // minutes
            'google_maps_api_key' => 'sometimes|string',
            'firebase_api_key' => 'sometimes|string',
            'pusher_app_id' => 'sometimes|string',
            'pusher_key' => 'sometimes|string',
            'pusher_secret' => 'sometimes|string',
            'pusher_cluster' => 'sometimes|string',
        ]);

        foreach ($validated as $key => $value) {
            Setting::updateOrCreate(
                ['key' => $key, 'category' => 'api'],
                ['value' => $value]
            );
        }

        Cache::forget('settings');

        return response()->json([
            'success' => true,
            'message' => 'API settings updated successfully',
        ]);
    }

    /**
     * Reset settings to defaults
     */
    public function reset(Request $request)
    {
        $category = $request->get('category');

        if ($category) {
            Setting::where('category', $category)->delete();
        } else {
            Setting::truncate();
        }

        // Clear cache
        Cache::forget('settings');

        return response()->json([
            'success' => true,
            'message' => 'Settings reset successfully',
        ]);
    }
}
