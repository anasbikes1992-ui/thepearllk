<?php

return [
    'webxpay' => [
        'api_url' => env('WEBXPAY_BASE_URL', 'https://test.webxpay.com'),
        'merchant_id' => env('WEBXPAY_MERCHANT_ID', ''),
        'secret_key' => env('WEBXPAY_SECRET', ''),
    ],
];
