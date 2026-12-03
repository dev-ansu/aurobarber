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
    'google_drive' => [
        'enabled' => env('GOOGLE_DRIVE_BACKUP_ENABLED', false),
        'client_id' => env('GOOGLE_DRIVE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_DRIVE_CLIENT_SECRET'),
        'refresh_token' => env('GOOGLE_DRIVE_REFRESH_TOKEN'),
        'folder_id' => env('GOOGLE_DRIVE_FOLDER_ID'),
    ],
    'saas_master' => [
        'name' => env('SAAS_MASTER_NAME'),
        'email' => env('SAAS_MASTER_EMAIL'),
        'password' => env('SAAS_MASTER_PASSWORD'),
        'trial_days' => (int) env('SAAS_TRIAL_DAYS', 14),
    ],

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

    'turnstile' => [
        'site_key' => env('TURNSTILE_SITE_KEY'),
        'secret_key' => env('TURNSTILE_SECRET_KEY'),
    ],

    'google_tag' => [
        'id' => env('GOOGLE_TAG_ID', 'GTM-PP9RF2SG'),
    ],

    'evolution' => [
        'url' => rtrim((string) env('EVOLUTION_API_URL', ''), '/'),
        'api_key' => env('EVOLUTION_API_KEY'),
        'timeout' => (int) env('EVOLUTION_API_TIMEOUT', 15),
        'instance_prefix' => env('EVOLUTION_INSTANCE_PREFIX', 'aurobarber'),
        'system_instance' => env('EVOLUTION_SYSTEM_INSTANCE'),
    ],

];
