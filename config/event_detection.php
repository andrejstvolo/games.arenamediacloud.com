<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Event Detection API Configuration
    |--------------------------------------------------------------------------
    |
    | Here you can configure the settings for the event detection API.
    |
    */

    'api_url' => env('EVENT_DETECTION_API_URL', 'https://api.eventdetection.com'),
    'api_key' => env('EVENT_DETECTION_API_KEY'),

    /*
    |--------------------------------------------------------------------------
    | Detection Settings
    |--------------------------------------------------------------------------
    |
    | Configure the detection interval and confidence threshold.
    |
    */

    'interval' => env('EVENT_DETECTION_INTERVAL', 5), // seconds
    'confidence_threshold' => env('EVENT_DETECTION_CONFIDENCE_THRESHOLD', 0.8),

    /*
    |--------------------------------------------------------------------------
    | Event Types
    |--------------------------------------------------------------------------
    |
    | Configure which types of events to detect.
    |
    */

    'detect_events' => [
        'scoring' => true,
        'fouls' => true,
        'timeouts' => true,
        'substitutions' => true,
        'crowd_reaction' => true,
        'player_reactions' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Cache Settings
    |--------------------------------------------------------------------------
    |
    | Configure how long to cache detected events.
    |
    */

    'cache_duration' => env('EVENT_DETECTION_CACHE_DURATION', 24), // hours
    'max_cached_events' => env('EVENT_DETECTION_MAX_CACHED_EVENTS', 100),
]; 