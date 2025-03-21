<?php

return [
    /*
    |--------------------------------------------------------------------------
    | AI Assistant API Configuration
    |--------------------------------------------------------------------------
    |
    | Here you can configure the settings for the AI assistant API.
    |
    */

    'api_url' => env('AI_ASSISTANT_API_URL', 'https://api.aiassistant.com'),
    'api_key' => env('AI_ASSISTANT_API_KEY'),

    /*
    |--------------------------------------------------------------------------
    | Model Settings
    |--------------------------------------------------------------------------
    |
    | Configure the AI model and its parameters.
    |
    */

    'model' => env('AI_ASSISTANT_MODEL', 'gpt-4'),
    'max_tokens' => env('AI_ASSISTANT_MAX_TOKENS', 1000),
    'temperature' => env('AI_ASSISTANT_TEMPERATURE', 0.7),

    /*
    |--------------------------------------------------------------------------
    | Command Settings
    |--------------------------------------------------------------------------
    |
    | Configure command processing settings.
    |
    */

    'command_timeout' => env('AI_ASSISTANT_COMMAND_TIMEOUT', 30), // seconds
    'max_retries' => env('AI_ASSISTANT_MAX_RETRIES', 3),
    'retry_delay' => env('AI_ASSISTANT_RETRY_DELAY', 1), // seconds

    /*
    |--------------------------------------------------------------------------
    | Cache Settings
    |--------------------------------------------------------------------------
    |
    | Configure how long to cache command responses.
    |
    */

    'cache_duration' => env('AI_ASSISTANT_CACHE_DURATION', 5), // minutes
    'cache_enabled' => env('AI_ASSISTANT_CACHE_ENABLED', true),

    /*
    |--------------------------------------------------------------------------
    | Rate Limiting
    |--------------------------------------------------------------------------
    |
    | Configure rate limiting for the AI assistant.
    |
    */

    'rate_limit' => env('AI_ASSISTANT_RATE_LIMIT', 60), // requests per minute
    'rate_limit_window' => env('AI_ASSISTANT_RATE_LIMIT_WINDOW', 60), // seconds
]; 