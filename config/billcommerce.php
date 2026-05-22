<?php

return [
    'url' => rtrim(env('BILLCOMMERCE_URL', env('BILLING_URL', '')), '/'),
    'master_token' => env('BILLCOMMERCE_MASTER_TOKEN', env('BILLING_MASTER_TOKEN', '')),
    'webhook_secret' => env('BILLCOMMERCE_WEBHOOK_SECRET', env('BILLING_WEBHOOK_SECRET', '')),
    'origin' => env('BILLCOMMERCE_ORIGIN', env('BILLING_ORIGIN', 'app')),
    'webhook_path' => env('BILLCOMMERCE_WEBHOOK_PATH', 'api/v1/webhooks/billcommerce'),
    'legacy_webhook_path' => env('BILLCOMMERCE_LEGACY_WEBHOOK_PATH', 'api/v1/webhooks/billing'),

    'user_model' => env('BILLCOMMERCE_USER_MODEL', 'App\\Models\\User'),

    'tables' => [
        'tokens' => env('BILLCOMMERCE_TABLE_TOKENS', 'billcommerce_tokens'),
        'configs' => env('BILLCOMMERCE_TABLE_CONFIGS', 'billcommerce_configs'),
        'products' => env('BILLCOMMERCE_TABLE_PRODUCTS', 'billcommerce_products'),
    ],

    'models' => [
        'token' => \Clonixdev\Billcommerce\Models\BillcommerceToken::class,
        'config' => \Clonixdev\Billcommerce\Models\BillcommerceConfig::class,
        'product' => \Clonixdev\Billcommerce\Models\BillcommerceProduct::class,
    ],

    'routes' => [
        'enabled' => env('BILLCOMMERCE_ROUTES_ENABLED', true),
        'prefix' => env('BILLCOMMERCE_ROUTES_PREFIX', 'api/v1'),
        'middleware' => ['api', 'auth:sanctum'],
        'webhook_middleware' => ['api'],
    ],
];
