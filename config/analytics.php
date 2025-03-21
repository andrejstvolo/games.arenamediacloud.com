<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Analytics Settings
    |--------------------------------------------------------------------------
    |
    | This file contains the configuration settings for the analytics system.
    |
    */

    /*
    |--------------------------------------------------------------------------
    | Cache Settings
    |--------------------------------------------------------------------------
    */
    'cache' => [
        'duration' => env('ANALYTICS_CACHE_DURATION', 300), // 5 minutes
        'max_data_points' => env('ANALYTICS_MAX_DATA_POINTS', 1000),
    ],

    /*
    |--------------------------------------------------------------------------
    | Metrics Settings
    |--------------------------------------------------------------------------
    */
    'metrics' => [
        'viewer' => [
            'track_peak_viewers' => true,
            'track_average_viewers' => true,
            'track_unique_viewers' => true,
            'track_geographic_distribution' => true,
        ],
        'engagement' => [
            'track_chat_messages' => true,
            'track_social_shares' => true,
            'track_clip_creations' => true,
            'track_donations' => true,
        ],
        'performance' => [
            'track_stream_health' => true,
            'track_bandwidth_usage' => true,
            'track_latency' => true,
            'track_error_rates' => true,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Report Settings
    |--------------------------------------------------------------------------
    */
    'reports' => [
        'formats' => [
            'pdf' => [
                'enabled' => true,
                'template' => 'analytics.reports.pdf',
            ],
            'csv' => [
                'enabled' => true,
                'delimiter' => ',',
            ],
            'excel' => [
                'enabled' => true,
                'sheet_name' => 'Analytics Report',
            ],
        ],
        'default_period' => '30d', // 30 days
        'max_period' => '365d', // 1 year
    ],

    /*
    |--------------------------------------------------------------------------
    | Visualization Settings
    |--------------------------------------------------------------------------
    */
    'visualization' => [
        'charts' => [
            'viewer_trends' => [
                'type' => 'line',
                'refresh_interval' => 60, // seconds
            ],
            'engagement_metrics' => [
                'type' => 'bar',
                'refresh_interval' => 300, // seconds
            ],
            'geographic_distribution' => [
                'type' => 'map',
                'refresh_interval' => 3600, // seconds
            ],
        ],
        'default_timezone' => 'UTC',
    ],

    /*
    |--------------------------------------------------------------------------
    | Export Settings
    |--------------------------------------------------------------------------
    */
    'export' => [
        'max_rows' => env('ANALYTICS_EXPORT_MAX_ROWS', 10000),
        'chunk_size' => env('ANALYTICS_EXPORT_CHUNK_SIZE', 1000),
        'temp_storage' => storage_path('app/temp/analytics'),
    ],
]; 