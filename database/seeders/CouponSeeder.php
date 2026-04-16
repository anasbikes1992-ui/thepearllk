<?php

namespace Database\Seeders;

use App\Models\Coupon;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Log;

class CouponSeeder extends Seeder
{
    public function run(): void
    {
        Log::info('CouponSeeder started');

        $coupons = [
            // Welcome coupon for new users
            [
                'code' => 'WELCOME10',
                'type' => 'percentage',
                'value' => 10,
                'min_purchase' => 5000,
                'max_discount' => 2000,
                'usage_limit' => 1000,
                'applicable_to' => 'all',
                'description' => 'Welcome offer - 10% off your first booking (max 2000 LKR)',
                'starts_at' => Carbon::now(),
                'expires_at' => Carbon::now()->addYear(),
                'is_active' => true,
            ],

            // Summer campaign
            [
                'code' => 'SUMMER2024',
                'type' => 'fixed',
                'value' => 1500,
                'min_purchase' => 10000,
                'max_discount' => null,
                'usage_limit' => 500,
                'applicable_to' => 'stays',
                'description' => 'Summer special - 1500 LKR off on stays',
                'starts_at' => Carbon::parse('2024-06-01'),
                'expires_at' => Carbon::parse('2024-08-31'),
                'is_active' => true,
            ],

            // First booking discount
            [
                'code' => 'FIRST50',
                'type' => 'percentage',
                'value' => 50,
                'min_purchase' => 3000,
                'max_discount' => 5000,
                'usage_limit' => 2000,
                'applicable_to' => 'all',
                'description' => 'First booking special - 50% off (max 5000 LKR)',
                'starts_at' => Carbon::now(),
                'expires_at' => Carbon::now()->addMonths(6),
                'is_active' => true,
            ],

            // Vehicle rental promotion
            [
                'code' => 'RIDE2024',
                'type' => 'fixed',
                'value' => 1000,
                'min_purchase' => 5000,
                'max_discount' => null,
                'usage_limit' => 300,
                'applicable_to' => 'vehicles',
                'description' => '1000 LKR off on vehicle rentals',
                'starts_at' => Carbon::now(),
                'expires_at' => Carbon::now()->addMonths(3),
                'is_active' => true,
            ],

            // Experience booking discount
            [
                'code' => 'EXPLORE20',
                'type' => 'percentage',
                'value' => 20,
                'min_purchase' => 8000,
                'max_discount' => 3000,
                'usage_limit' => 400,
                'applicable_to' => 'experiences',
                'description' => '20% off on experiences (max 3000 LKR)',
                'starts_at' => Carbon::now(),
                'expires_at' => Carbon::now()->addMonths(4),
                'is_active' => true,
            ],

            // Event ticket discount
            [
                'code' => 'EVENT15',
                'type' => 'percentage',
                'value' => 15,
                'min_purchase' => 2000,
                'max_discount' => 2500,
                'usage_limit' => 600,
                'applicable_to' => 'events',
                'description' => '15% off on event tickets (max 2500 LKR)',
                'starts_at' => Carbon::now(),
                'expires_at' => Carbon::now()->addMonths(5),
                'is_active' => true,
            ],

            // Property investment promotion
            [
                'code' => 'INVEST5K',
                'type' => 'fixed',
                'value' => 5000,
                'min_purchase' => 100000,
                'max_discount' => null,
                'usage_limit' => 50,
                'applicable_to' => 'properties',
                'description' => '5000 LKR off on property bookings',
                'starts_at' => Carbon::now(),
                'expires_at' => Carbon::now()->addMonths(6),
                'is_active' => true,
            ],

            // SME services discount
            [
                'code' => 'SME10',
                'type' => 'percentage',
                'value' => 10,
                'min_purchase' => 3000,
                'max_discount' => 1500,
                'usage_limit' => 800,
                'applicable_to' => 'sme',
                'description' => '10% off on SME services (max 1500 LKR)',
                'starts_at' => Carbon::now(),
                'expires_at' => Carbon::now()->addMonths(3),
                'is_active' => true,
            ],

            // Weekend special
            [
                'code' => 'WEEKEND25',
                'type' => 'percentage',
                'value' => 25,
                'min_purchase' => 15000,
                'max_discount' => 4000,
                'usage_limit' => 200,
                'applicable_to' => 'stays',
                'description' => 'Weekend getaway - 25% off (max 4000 LKR)',
                'starts_at' => Carbon::now(),
                'expires_at' => Carbon::now()->addMonths(2),
                'is_active' => true,
            ],

            // Referral reward coupon
            [
                'code' => 'REFER500',
                'type' => 'fixed',
                'value' => 500,
                'min_purchase' => 0,
                'max_discount' => null,
                'usage_limit' => 5000,
                'applicable_to' => 'all',
                'description' => 'Referral bonus - 500 LKR off',
                'starts_at' => Carbon::now(),
                'expires_at' => Carbon::now()->addYear(),
                'is_active' => true,
            ],
        ];

        foreach ($coupons as $couponData) {
            Coupon::create($couponData);
        }

        Log::info('CouponSeeder completed', ['count' => count($coupons)]);
    }
}
