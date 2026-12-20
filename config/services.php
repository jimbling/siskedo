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
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Bridge e-Rapor (API lokal read-only, HMAC-SHA256)
    |--------------------------------------------------------------------------
    */
    'erapor_bridge' => [
        'url' => rtrim((string) env('ERAPOR_BRIDGE_URL', 'http://127.0.0.1:8536'), '/'),
        'client_id' => (string) env('ERAPOR_BRIDGE_CLIENT_ID', ''),
        'client_secret' => (string) env('ERAPOR_BRIDGE_CLIENT_SECRET', ''),
        'timeout' => (int) env('ERAPOR_BRIDGE_TIMEOUT', 30),
        // Opsional: Cloudflare Access service token untuk pull lewat tunnel.
        'access_client_id' => (string) env('ERAPOR_BRIDGE_ACCESS_CLIENT_ID', ''),
        'access_client_secret' => (string) env('ERAPOR_BRIDGE_ACCESS_CLIENT_SECRET', ''),
    ],

    /*
    |--------------------------------------------------------------------------
    | Penerima Push e-Rapor (Bridge laptop -> SISKEDO, HMAC-SHA256)
    |--------------------------------------------------------------------------
    | Nilai di sini hanya fallback; pengaturan dari menu Rapor -> Koneksi
    | e-Rapor (tabel settings, terenkripsi) lebih diutamakan.
    */
    'erapor_push' => [
        'enabled' => filter_var(env('ERAPOR_PUSH_ENABLED', true), FILTER_VALIDATE_BOOL),
        'client_id' => (string) env('ERAPOR_PUSH_CLIENT_ID', ''),
        'client_secret' => (string) env('ERAPOR_PUSH_CLIENT_SECRET', ''),
    ],

];
