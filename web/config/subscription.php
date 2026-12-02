<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Payments switch
    |--------------------------------------------------------------------------
    |
    | true:  free plan with limits, paid plans through Stripe (local development).
    | false: everything is free and unlimited; pricing, checkout and the Stripe
    |        webhook answer 404 and no payment link is shown (production).
    |
    */
    'payments_enabled' => (bool) env('PRICING', false),

    /*
    |--------------------------------------------------------------------------
    | Stripe Configuration
    |--------------------------------------------------------------------------
    */
    'stripe' => [
        'key' => env('STRIPE_KEY'),
        'secret' => env('STRIPE_SECRET'),
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
        // Prices in EUR (human-readable values from .env)
        'prices' => [
            'monthly' => (int) env('STRIPE_PRICE_MONTHLY', 5),
            'yearly' => (int) env('STRIPE_PRICE_YEARLY', 50),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Subscription Limits
    |--------------------------------------------------------------------------
    */
    'limits' => [
        'free' => [
            'max_galleries' => (int) env('SUBSCRIPTION_FREE_MAX_GALLERIES', 10),
            'max_pictures_per_gallery' => (int) env('SUBSCRIPTION_FREE_MAX_PICTURES_PER_GALLERY', 20),
        ],
        'paid' => [
            'max_galleries' => null, // unlimited
            'max_pictures_per_gallery' => null, // unlimited
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Cancellation Policy
    |--------------------------------------------------------------------------
    |
    | Number of days after first subscription purchase during which
    | the user can cancel and get a full refund.
    |
    */
    'cancellation_period_days' => (int) env('SUBSCRIPTION_CANCELLATION_DAYS', 15),

    /*
    |--------------------------------------------------------------------------
    | Display Prices (EUR) - uses same values as Stripe prices
    |--------------------------------------------------------------------------
    */
    'prices' => [
        'monthly' => (int) env('STRIPE_PRICE_MONTHLY', 5),
        'yearly' => (int) env('STRIPE_PRICE_YEARLY', 50),
    ],
];
