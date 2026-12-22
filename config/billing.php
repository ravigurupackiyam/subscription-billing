<?php
return [
    'timezone' => 'Asia/Kolkata',
    'usage_rate_limit' => (int) env('USAGE_RATE_LIMIT', 120),
    'admin_token' => env('BILLING_ADMIN_TOKEN'),
];
