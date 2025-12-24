<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Webhook Configuration
    |--------------------------------------------------------------------------
    */
    'webhook' => [
        'url' => env('WEBHOOK_URL', 'https://webhook.site/example'),
        'auth_key' => env('WEBHOOK_AUTH_KEY', ''),
        'timeout' => env('WEBHOOK_TIMEOUT', 30),
        'retry_times' => env('WEBHOOK_RETRY_TIMES', 3),
        'retry_sleep' => env('WEBHOOK_RETRY_SLEEP', 1000), // milliseconds
    ],

    /*
    |--------------------------------------------------------------------------
    | Rate Limiting Configuration
    |--------------------------------------------------------------------------
    */
    'rate_limit' => [
        'messages_per_interval' => env('MESSAGE_RATE_LIMIT', 2),
        'interval_seconds' => env('MESSAGE_RATE_INTERVAL', 5),
    ],

    /*
    |--------------------------------------------------------------------------
    | Message Configuration
    |--------------------------------------------------------------------------
    */
    'message' => [
        'max_length' => env('MESSAGE_MAX_LENGTH', 160),
        'cache_ttl' => env('MESSAGE_CACHE_TTL', 86400), // 24 hours
    ],

    /*
    |--------------------------------------------------------------------------
    | Processing Configuration
    |--------------------------------------------------------------------------
    */
    'processing' => [
        'batch_size' => env('MESSAGE_BATCH_SIZE', 100),
        'chunk_size' => env('MESSAGE_CHUNK_SIZE', 10),
    ],
];
