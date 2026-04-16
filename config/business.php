<?php

return [
    /*
    |--------------------------------------------------------------------------
    | PearlHub Pro Business Rules Configuration
    |--------------------------------------------------------------------------
    |
    | Commission rates, subscription fees, and business logic constants
    | used throughout the platform. All monetary values in LKR unless specified.
    |
    */

    // Property vertical
    'property_commission_rate' => env('PROPERTY_COMMISSION_RATE', 2), // 2%
    'property_cashback_rate' => env('PROPERTY_CASHBACK_RATE', 0.5), // 0.5%

    // Vehicles vertical
    'vehicle_monthly_fee' => env('VEHICLE_MONTHLY_FEE', 9500), // LKR 9,500/month

    // Experiences vertical
    'experience_monthly_fee' => env('EXPERIENCE_MONTHLY_FEE', 29500), // LKR 29,500/month
    'experience_platform_fee_rate' => env('EXPERIENCE_PLATFORM_FEE_RATE', 10), // 10%

    // Events vertical
    'events_commission_rate' => env('EVENTS_COMMISSION_RATE', 8), // 8%

    // SME vertical
    'sme_premium_fee' => env('SME_PREMIUM_FEE', 6500), // LKR 6,500/month

    // Social vertical
    'social_premium_fee' => env('SOCIAL_PREMIUM_FEE', 3300), // LKR 3,300/month

    // Stays vertical
    'vat_rate' => env('VAT_RATE', 12), // 12% VAT
    'tourism_tax_rate' => env('TOURISM_TAX_RATE', 1), // 1% tourism tax

    // Platform fees
    'platform_fee_rate' => env('PLATFORM_FEE_RATE', 10), // Default 10% platform commission

    // Pearl Points
    'points_per_100_lkr' => env('POINTS_PER_100_LKR', 1), // 1 point per LKR 100 spent
    'points_tiers' => [
        'bronze' => 0,
        'silver' => 1000,
        'gold' => 5000,
        'platinum' => 10000,
    ],

    // Taxi
    'taxi_base_fare' => env('TAXI_BASE_FARE', 100), // LKR 100
    'taxi_per_km_rate' => env('TAXI_PER_KM_RATE', 50), // LKR 50/km
    'taxi_waiting_charge_per_minute' => env('TAXI_WAITING_CHARGE', 5), // LKR 5/min

    // Supported payment methods
    'payment_methods' => ['webxpay_card', 'wallet', 'cash'],

    // Supported languages
    'supported_languages' => ['en', 'si', 'ta', 'zh', 'hi', 'ar', 'fr', 'de'],

    // WebxPay configuration
    'webxpay' => [
        'api_key' => env('WEBXPAY_API_KEY'),
        'secret_key' => env('WEBXPAY_SECRET_KEY'),
        'merchant_id' => env('WEBXPAY_MERCHANT_ID'),
        'api_url' => env('WEBXPAY_API_URL', 'https://api.webxpay.com'),
        'webhook_secret' => env('WEBXPAY_WEBHOOK_SECRET'),
    ],
];
