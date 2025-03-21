<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Highlight Generation Service Configuration
    |--------------------------------------------------------------------------
    |
    | This file contains the configuration settings for the highlight generation
    | service that integrates with the No-Code Architects Toolkit.
    |
    */

    // API Configuration
    'api_url' => env('HIGHLIGHT_API_URL', 'https://highlights.arenahd.eu'),
    'api_key' => env('HIGHLIGHT_API_KEY'),

    // Detection Settings
    'detection_sensitivity' => env('HIGHLIGHT_DETECTION_SENSITIVITY', 0.7),
    'min_clip_duration' => env('HIGHLIGHT_MIN_CLIP_DURATION', 10),
    'max_clip_duration' => env('HIGHLIGHT_MAX_CLIP_DURATION', 30),

    // Event Types
    'detect_events' => [
        'scoring' => true,
        'fouls' => true,
        'timeouts' => true,
        'crowd_reaction' => true,
        'player_reactions' => true,
        'celebrations' => true,
    ],

    // Output Formats
    'output_formats' => [
        'facebook' => [
            'enabled' => true,
            'resolution' => '1080p',
            'max_duration' => 60,
            'aspect_ratio' => '16:9',
            'bitrate' => '4000k',
        ],
        'twitter' => [
            'enabled' => true,
            'resolution' => '720p',
            'max_duration' => 140,
            'aspect_ratio' => '16:9',
            'bitrate' => '2500k',
        ],
        'instagram' => [
            'enabled' => true,
            'resolution' => '1080p',
            'max_duration' => 60,
            'aspect_ratio' => '1:1',
            'bitrate' => '3500k',
        ],
    ],

    // Branding
    'branding' => [
        'overlay_template' => env('HIGHLIGHT_OVERLAY_TEMPLATE', 'standard'),
        'logo_position' => env('HIGHLIGHT_LOGO_POSITION', 'top-right'),
        'score_overlay' => true,
        'custom_elements' => [
            'team_logos' => true,
            'player_stats' => true,
            'sponsor_logos' => true,
            'watermark' => true,
        ],
    ],

    // Processing
    'processing' => [
        'max_concurrent_jobs' => env('HIGHLIGHT_MAX_CONCURRENT_JOBS', 5),
        'priority_levels' => [
            'real-time' => 1,
            'high' => 2,
            'normal' => 3,
            'low' => 4,
        ],
        'retry_attempts' => env('HIGHLIGHT_RETRY_ATTEMPTS', 3),
        'retry_delay' => env('HIGHLIGHT_RETRY_DELAY', 5),
    ],

    // Storage
    'storage' => [
        'disk' => env('HIGHLIGHT_STORAGE_DISK', 's3'),
        'path' => env('HIGHLIGHT_STORAGE_PATH', 'highlights'),
        'retention_days' => env('HIGHLIGHT_RETENTION_DAYS', 30),
    ],

    // Notifications
    'notifications' => [
        'slack_webhook' => env('HIGHLIGHT_SLACK_WEBHOOK'),
        'email_notifications' => env('HIGHLIGHT_EMAIL_NOTIFICATIONS', true),
        'notify_on' => [
            'detection_started' => true,
            'highlight_generated' => true,
            'export_completed' => true,
            'errors' => true,
        ],
    ],
]; 