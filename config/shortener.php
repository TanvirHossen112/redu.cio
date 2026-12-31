<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Link Lifetime
    |--------------------------------------------------------------------------
    |
    | Default and maximum number of days a short link stays active, and how
    | many days an expired or deleted link is kept before it is purged.
    |
    */

    'default_ttl_days' => (int) env('SHORTENER_DEFAULT_TTL_DAYS', 1095),

    'max_ttl_days' => (int) env('SHORTENER_MAX_TTL_DAYS', 2190),

    'purge_grace_days' => (int) env('SHORTENER_PURGE_GRACE_DAYS', 30),

    /*
    |--------------------------------------------------------------------------
    | Idempotency
    |--------------------------------------------------------------------------
    |
    | Number of hours an Idempotency-Key is remembered for link creation.
    |
    */

    'idempotency_ttl_hours' => (int) env('SHORTENER_IDEMPOTENCY_TTL_HOURS', 24),

    /*
    |--------------------------------------------------------------------------
    | Rate Limiting
    |--------------------------------------------------------------------------
    |
    | Maximum number of links a single IP address may create per minute.
    |
    */

    'create_per_minute' => (int) env('SHORTENER_CREATE_PER_MINUTE', 20),

    /*
    |--------------------------------------------------------------------------
    | Reserved Aliases
    |--------------------------------------------------------------------------
    |
    | Custom aliases that may not be used because they clash with routes.
    |
    */

    'reserved_aliases' => ['api', 'about', 'up', 'build', 'storage', 'favicon.ico', 'robots.txt'],

];
