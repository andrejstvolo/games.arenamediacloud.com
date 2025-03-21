<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Default Payment Gateway
    |--------------------------------------------------------------------------
    |
    | The default payment gateway to use for processing payments.
    |
    */
    'default' => env('PAYMENT_GATEWAY', 'stripe'),

    /*
    |--------------------------------------------------------------------------
    | Payment Gateways
    |--------------------------------------------------------------------------
    |
    | Configuration for supported payment gateways.
    |
    */
    'gateways' => [
        'stripe' => [
            'key' => env('STRIPE_KEY'),
            'secret' => env('STRIPE_SECRET'),
            'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
            'currency' => env('STRIPE_CURRENCY', 'usd'),
        ],

        'paypal' => [
            'client_id' => env('PAYPAL_CLIENT_ID'),
            'client_secret' => env('PAYPAL_CLIENT_SECRET'),
            'webhook_id' => env('PAYPAL_WEBHOOK_ID'),
            'currency' => env('PAYPAL_CURRENCY', 'USD'),
            'mode' => env('PAYPAL_MODE', 'sandbox'), // sandbox or live
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Subscription Plans
    |--------------------------------------------------------------------------
    |
    | Define available subscription plans and their features.
    |
    */
    'plans' => [
        'basic' => [
            'name' => 'Basic Plan',
            'price' => 9.99,
            'interval' => 'month',
            'features' => [
                'HD Streaming',
                'Game Replays',
                'Basic Statistics',
            ],
            'stripe_price_id' => env('STRIPE_BASIC_PRICE_ID'),
            'paypal_plan_id' => env('PAYPAL_BASIC_PLAN_ID'),
        ],
        'premium' => [
            'name' => 'Premium Plan',
            'price' => 19.99,
            'interval' => 'month',
            'features' => [
                '4K Streaming',
                'Game Replays',
                'Advanced Statistics',
                'Multi-device Access',
                'Ad-free Experience',
            ],
            'stripe_price_id' => env('STRIPE_PREMIUM_PRICE_ID'),
            'paypal_plan_id' => env('PAYPAL_PREMIUM_PLAN_ID'),
        ],
        'enterprise' => [
            'name' => 'Enterprise Plan',
            'price' => 49.99,
            'interval' => 'month',
            'features' => [
                '4K Streaming',
                'Game Replays',
                'Advanced Statistics',
                'Multi-device Access',
                'Ad-free Experience',
                'API Access',
                'Custom Branding',
                'Priority Support',
            ],
            'stripe_price_id' => env('STRIPE_ENTERPRISE_PRICE_ID'),
            'paypal_plan_id' => env('PAYPAL_ENTERPRISE_PLAN_ID'),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Pay-Per-View Settings
    |--------------------------------------------------------------------------
    |
    | Configuration for pay-per-view game access.
    |
    */
    'pay_per_view' => [
        'enabled' => true,
        'default_price' => 4.99,
        'replay_access_hours' => 48,
        'minimum_price' => 1.99,
        'maximum_price' => 29.99,
    ],

    /*
    |--------------------------------------------------------------------------
    | Advertisement Campaign Settings
    |--------------------------------------------------------------------------
    |
    | Configuration for advertisement campaign payments.
    |
    */
    'advertisement' => [
        'minimum_budget' => 50.00,
        'cost_per_impression' => 0.001,
        'cost_per_click' => 0.05,
        'minimum_campaign_days' => 1,
        'maximum_campaign_days' => 90,
    ],

    /*
    |--------------------------------------------------------------------------
    | Payment Processing Settings
    |--------------------------------------------------------------------------
    |
    | General settings for payment processing.
    |
    */
    'processing' => [
        'currency' => env('PAYMENT_CURRENCY', 'USD'),
        'tax_rate' => env('PAYMENT_TAX_RATE', 0.00),
        'retry_after_hours' => 24,
        'max_retry_attempts' => 3,
        'refund_window_days' => 30,
    ],

    /*
    |--------------------------------------------------------------------------
    | Webhook Settings
    |--------------------------------------------------------------------------
    |
    | Configuration for payment gateway webhooks.
    |
    */
    'webhooks' => [
        'tolerance_minutes' => 5,
        'verify_signature' => true,
        'store_attempts' => true,
    ],
]; 