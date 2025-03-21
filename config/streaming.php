<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Streaming Service Configuration
    |--------------------------------------------------------------------------
    |
    | This file contains the configuration settings for the streaming service.
    | These settings control how video streams are handled, including Ant Media
    | Server for live streaming and Restreamer for live feed ingestion.
    |
    */

    // Ant Media Server Configuration
    'ant_media' => [
        'url' => env('ANT_MEDIA_URL', 'https://origin.arenahd.eu'),
        'key' => env('ANT_MEDIA_KEY'),
        'app_name' => env('ANT_MEDIA_APP', 'LiveApp'),
        'cluster_enabled' => env('ANT_MEDIA_CLUSTER', false),
        'adaptive_streaming' => env('ANT_MEDIA_ADAPTIVE', true),
        'webrtc_enabled' => env('ANT_MEDIA_WEBRTC', true),
        'hls_enabled' => env('ANT_MEDIA_HLS', true),
        'dash_enabled' => env('ANT_MEDIA_DASH', true),
        'recording_enabled' => env('ANT_MEDIA_RECORDING', true),
        'object_detection' => env('ANT_MEDIA_OBJECT_DETECTION', false),
    ],

    // Restreamer Configuration
    'restreamer' => [
        'url' => env('RESTREAMER_URL', 'https://in.arenahd.eu'),
        'key' => env('RESTREAMER_KEY'),
        'ingest_types' => [
            'camera' => [
                'enabled' => true,
                'max_bitrate' => '6000k',
                'audio_enabled' => true,
            ],
            'mobile' => [
                'enabled' => true,
                'max_bitrate' => '4000k',
                'audio_enabled' => true,
            ],
            'external' => [
                'enabled' => true,
                'max_bitrate' => '8000k',
                'audio_enabled' => true,
            ],
        ],
        'encoding_profiles' => [
            'high' => [
                'video_codec' => 'h264',
                'audio_codec' => 'aac',
                'video_bitrate' => '4000k',
                'audio_bitrate' => '192k',
                'framerate' => 30,
            ],
            'medium' => [
                'video_codec' => 'h264',
                'audio_codec' => 'aac',
                'video_bitrate' => '2500k',
                'audio_bitrate' => '128k',
                'framerate' => 30,
            ],
            'low' => [
                'video_codec' => 'h264',
                'audio_codec' => 'aac',
                'video_bitrate' => '1000k',
                'audio_bitrate' => '96k',
                'framerate' => 30,
            ],
        ],
    ],

    // Stream Settings
    'qualities' => [
        '1080p' => [
            'resolution' => '1920x1080',
            'bitrate' => '5000k',
            'audio_bitrate' => '192k',
        ],
        '720p' => [
            'resolution' => '1280x720',
            'bitrate' => '2800k',
            'audio_bitrate' => '128k',
        ],
        '480p' => [
            'resolution' => '854x480',
            'bitrate' => '1400k',
            'audio_bitrate' => '96k',
        ],
        '360p' => [
            'resolution' => '640x360',
            'bitrate' => '800k',
            'audio_bitrate' => '64k',
        ],
    ],

    // Security Settings
    'token_lifetime' => env('STREAMING_TOKEN_LIFETIME', 3600), // 1 hour
    'max_connections_per_user' => env('STREAMING_MAX_CONNECTIONS', 2),
    'allowed_ip_ranges' => explode(',', env('STREAMING_ALLOWED_IP_RANGES', '*')),
    'cors_origins' => explode(',', env('STREAMING_CORS_ORIGINS', '*')),

    // Recording Settings
    'recording' => [
        'enabled' => env('STREAMING_RECORDING_ENABLED', true),
        'storage_path' => env('STREAMING_RECORDING_PATH', 'recordings'),
        'format' => env('STREAMING_RECORDING_FORMAT', 'mp4'),
        'retention_days' => env('STREAMING_RECORDING_RETENTION', 30),
    ],

    // Cache Settings
    'cache' => [
        'token_prefix' => 'stream_token:',
        'health_prefix' => 'stream_health:',
        'playlist_prefix' => 'stream_playlist:',
    ],

    // Monitoring
    'monitoring' => [
        'enabled' => env('STREAMING_MONITORING_ENABLED', true),
        'metrics_interval' => env('STREAMING_METRICS_INTERVAL', 30), // seconds
        'alert_on' => [
            'high_latency' => env('STREAMING_ALERT_LATENCY', 5000), // ms
            'dropped_frames' => env('STREAMING_ALERT_DROPPED_FRAMES', 100),
            'low_bitrate' => env('STREAMING_ALERT_LOW_BITRATE', 500000), // bps
        ],
    ],

    // Fallback Settings
    'fallback' => [
        'enabled' => env('STREAMING_FALLBACK_ENABLED', true),
        'url' => env('STREAMING_FALLBACK_URL'),
        'threshold' => env('STREAMING_FALLBACK_THRESHOLD', 30), // seconds
    ],
]; 