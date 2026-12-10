<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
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

    // Configuração geral Google.
    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI'),
    ],

    // Configuração utilizada pelo GmailApiService.
    'gmail' => [
        'client_id' => env(
            'GMAIL_CLIENT_ID',
            env('GOOGLE_CLIENT_ID')
        ),

        'client_secret' => env(
            'GMAIL_CLIENT_SECRET',
            env('GOOGLE_CLIENT_SECRET')
        ),

        'redirect' => env(
            'GMAIL_REDIRECT_URI',
            env('GOOGLE_REDIRECT_URI')
        ),

        'recovery_email' => env(
            'GMAIL_RECOVERY_EMAIL',
            'byteshelf2026@gmail.com'
        ),
    ],

];
