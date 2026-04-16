<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            // General Settings
            ['category' => 'general', 'key' => 'site_name', 'value' => 'PearlHub Pro'],
            ['category' => 'general', 'key' => 'site_description', 'value' => 'Your all-in-one super-app platform'],
            ['category' => 'general', 'key' => 'contact_email', 'value' => 'support@pearlhub.com'],
            ['category' => 'general', 'key' => 'contact_phone', 'value' => '+1234567890'],
            ['category' => 'general', 'key' => 'default_language', 'value' => 'en'],
            ['category' => 'general', 'key' => 'timezone', 'value' => 'UTC'],

            // Payment Settings
            ['category' => 'payment', 'key' => 'stripe_enabled', 'value' => 'true'],
            ['category' => 'payment', 'key' => 'paypal_enabled', 'value' => 'true'],
            ['category' => 'payment', 'key' => 'commission_rate', 'value' => '20'],
            ['category' => 'payment', 'key' => 'minimum_payout', 'value' => '50'],
            ['category' => 'payment', 'key' => 'payout_schedule', 'value' => 'weekly'],

            // Feature Settings
            ['category' => 'features', 'key' => 'bookings_enabled', 'value' => 'true'],
            ['category' => 'features', 'key' => 'reviews_enabled', 'value' => 'true'],
            ['category' => 'features', 'key' => 'chat_enabled', 'value' => 'true'],
            ['category' => 'features', 'key' => 'notifications_enabled', 'value' => 'true'],
            ['category' => 'features', 'key' => 'email_notifications', 'value' => 'true'],
            ['category' => 'features', 'key' => 'sms_notifications', 'value' => 'false'],
            ['category' => 'features', 'key' => 'push_notifications', 'value' => 'true'],
            ['category' => 'features', 'key' => 'maintenance_mode', 'value' => 'false'],
            ['category' => 'features', 'key' => 'registration_enabled', 'value' => 'true'],

            // Security Settings
            ['category' => 'security', 'key' => 'require_email_verification', 'value' => 'true'],
            ['category' => 'security', 'key' => 'require_phone_verification', 'value' => 'false'],
            ['category' => 'security', 'key' => 'two_factor_enabled', 'value' => 'false'],
            ['category' => 'security', 'key' => 'password_min_length', 'value' => '8'],
            ['category' => 'security', 'key' => 'password_require_uppercase', 'value' => 'true'],
            ['category' => 'security', 'key' => 'password_require_lowercase', 'value' => 'true'],
            ['category' => 'security', 'key' => 'password_require_numbers', 'value' => 'true'],
            ['category' => 'security', 'key' => 'password_require_symbols', 'value' => 'false'],
            ['category' => 'security', 'key' => 'max_login_attempts', 'value' => '5'],
            ['category' => 'security', 'key' => 'lockout_duration', 'value' => '15'],

            // API Settings
            ['category' => 'api', 'key' => 'api_rate_limit', 'value' => '100'],
            ['category' => 'api', 'key' => 'api_rate_limit_window', 'value' => '1'],
        ];

        foreach ($settings as $setting) {
            Setting::updateOrCreate(
                ['key' => $setting['key']],
                $setting
            );
        }
    }
}
