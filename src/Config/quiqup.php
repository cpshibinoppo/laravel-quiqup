<?php

return [
    'client_id' => env('QUIQUP_CLIENT_ID'),
    'client_secret' => env('QUIQUP_CLIENT_SECRET'),
    
    /*
     * Environment: 'staging' or 'production'
     */
    'environment' => env('QUIQUP_ENV', 'staging'),

    'urls' => [
        'staging' => 'https://stoplight.io/mocks/quiqup/api-documentation',
        'production' => 'https://api.staging.quiqup.com',
    ],
];