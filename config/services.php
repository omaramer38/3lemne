<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'paymob' => [
        'base_url' => env('PAYMOB_BASE_URL', 'https://accept.paymob.com'),
        'secret_key' => env('PAYMOB_SECRET_KEY'),
        'public_key' => env('PAYMOB_PUBLIC_KEY'),
        'integration_id' => env('PAYMOB_INTEGRATION_ID'),
        'hmac_secret' => env('PAYMOB_HMAC_SECRET'),
        'currency' => env('PAYMOB_CURRENCY', 'EGP'),
    ],

    'ai' => [
        'api_key' => env('GROQ_API_KEY') ?: env('AI_API_KEY'),
        'base_url' => env('AI_BASE_URL', 'https://api.groq.com/openai/v1'),
        'model' => env('AI_MODEL', 'qwen/qwen3.8-27b'),
    ],

    'bunny_stream' => [
        'enabled' => (bool) env('BUNNY_STREAM_ENABLED', false),
        'library_id' => env('BUNNY_STREAM_LIBRARY_ID'),
        'api_key' => env('BUNNY_STREAM_API_KEY'),
        'token_key' => env('BUNNY_STREAM_TOKEN_KEY'),
        'cdn_host' => env('BUNNY_STREAM_CDN_HOST'),
        'embed_ttl_seconds' => (int) env('BUNNY_STREAM_EMBED_TTL', 1800),
        'estimated_bandwidth_egp_per_gb' => (float) env('BUNNY_EST_BW_EGP_PER_GB', 3.0),
        'estimated_storage_egp_per_gb' => (float) env('BUNNY_EST_STORAGE_EGP_PER_GB', 0.5),
        'max_bonus_bandwidth_gb_per_month' => (float) env('BUNNY_MAX_BONUS_GB_PER_MONTH', 2000.0),
    ],

];
