<?php

return [
    // Which product this install is (set per-app in .env). Reported to license.axcore.org and
    // stamped on every Organization created, so one license server can tell products apart.
    'product' => env('AXCORE_PRODUCT', 'salapp'),

    'license_server' => [
        'url' => env('LICENSE_SERVER_URL', 'https://license.axcore.org'),
        'secret' => env('LICENSE_SERVER_SECRET'),
    ],

    'paypal' => [
        'mode' => env('PAYPAL_MODE', 'sandbox'), // sandbox|live
        'client_id' => env('PAYPAL_CLIENT_ID'),
        'client_secret' => env('PAYPAL_CLIENT_SECRET'),
        'webhook_id' => env('PAYPAL_WEBHOOK_ID'),
        'plans' => [
            // PayPal billing plan IDs, created once per product in the PayPal dashboard/API
            // and pasted here. Both products currently use the same $29/mo, $299/yr pricing.
            'monthly' => env('PAYPAL_PLAN_MONTHLY'),
            'yearly' => env('PAYPAL_PLAN_YEARLY'),
        ],
    ],

    'branding' => [
        'footer' => 'Powered by Axcore Solutions',
    ],
];
