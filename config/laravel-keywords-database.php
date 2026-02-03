<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Database Connection Name
    |--------------------------------------------------------------------------
    |
    | The name of the database connection to use for shared keyword tables.
    | This connection will be automatically registered by the package.
    |
    */
    'connection' => env('KEYWORDS_DB_CONNECTION', 'keywords_database'),

    /*
    |--------------------------------------------------------------------------
    | Database Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for the shared keywords database connection.
    | PostgreSQL is recommended for production use.
    |
    */
    'database' => [
        'driver' => env('KEYWORDS_DB_DRIVER', 'pgsql'),
        'host' => env('KEYWORDS_DB_HOST', '127.0.0.1'),
        'port' => env('KEYWORDS_DB_PORT', 5432),
        'database' => env('KEYWORDS_DB_DATABASE', 'keywords_database'),
        'username' => env('KEYWORDS_DB_USERNAME', ''),
        'password' => env('KEYWORDS_DB_PASSWORD', ''),
        'charset' => env('KEYWORDS_DB_CHARSET', 'utf8'),
        'prefix' => env('KEYWORDS_DB_PREFIX', ''),
        'prefix_indexes' => true,
        'search_path' => env('KEYWORDS_DB_SCHEMA', 'public'),
        'sslmode' => env('KEYWORDS_DB_SSLMODE', 'prefer'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Connection Retry Settings
    |--------------------------------------------------------------------------
    |
    | Configure retry behavior for database connections. This helps handle
    | transient connection failures gracefully.
    |
    */
    'retry' => [
        'max_attempts' => env('KEYWORDS_DB_RETRY_ATTEMPTS', 3),
        'delay_ms' => env('KEYWORDS_DB_RETRY_DELAY', 100),
        'multiplier' => env('KEYWORDS_DB_RETRY_MULTIPLIER', 2),
    ],

    /*
    |--------------------------------------------------------------------------
    | Caching
    |--------------------------------------------------------------------------
    |
    | Configure caching for frequently accessed keyword data.
    |
    */
    'cache' => [
        'enabled' => env('KEYWORDS_DB_CACHE_ENABLED', true),
        'ttl' => env('KEYWORDS_DB_CACHE_TTL', 86400), // 24 hours
        'prefix' => env('KEYWORDS_DB_CACHE_PREFIX', 'keyword:'),
        'store' => env('KEYWORDS_DB_CACHE_STORE', null), // null = default cache store
    ],

    /*
    |--------------------------------------------------------------------------
    | Data Freshness
    |--------------------------------------------------------------------------
    |
    | Configure how long data is considered "fresh" before needing refresh.
    |
    */
    'freshness' => [
        'serp_results_hours' => env('KEYWORDS_DB_SERP_FRESHNESS', 24),
        'metrics_days' => env('KEYWORDS_DB_METRICS_FRESHNESS', 7),
        'research_days' => env('KEYWORDS_DB_RESEARCH_FRESHNESS', 7),
    ],

    /*
    |--------------------------------------------------------------------------
    | SERP Task Settings
    |--------------------------------------------------------------------------
    |
    | Configure settings for SERP task processing.
    |
    */
    'serp_tasks' => [
        'expiry_hours' => env('KEYWORDS_DB_TASK_EXPIRY', 48),
        'cleanup_enabled' => env('KEYWORDS_DB_TASK_CLEANUP', true),
    ],
];
