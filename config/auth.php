<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Default Authentication Guard
    |--------------------------------------------------------------------------
    |
    | This option controls the default authentication guard that will be used.
    | Supported: "web", "api", "admin"
    |
    */
    'default' => env('AUTH_GUARD', 'web'),

    /*
    |--------------------------------------------------------------------------
    | Authentication Guards
    |--------------------------------------------------------------------------
    |
    | Guards define how users are authenticated for each request.
    | Supported drivers: "session", "token"
    |
    */
    'guards' => [
        'web' => [
            'driver' => 'session',
            'provider' => 'users',
        ],

        'api' => [
            'driver' => 'token',
            'provider' => 'users',
            'hash' => false,
        ],

        'admin' => [
            'driver' => 'session',
            'provider' => 'admins',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | User Providers
    |--------------------------------------------------------------------------
    |
    | User providers define how users are retrieved from storage.
    |
    */
    'providers' => [
        'users' => [
            'driver' => 'database',
            'model' => Packages\Authentication\Models\User::class,
            'table' => 'users',
        ],

        'admins' => [
            'driver' => 'database',
            'model' => Packages\Authentication\Models\Admin::class,
            'table' => 'admins',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Password Reset Settings
    |--------------------------------------------------------------------------
    */
    'passwords' => [
        'users' => [
            'provider' => 'users',
            'table' => 'password_resets',
            'expire' => 60, // Minutes
            'throttle' => 60, // Seconds between requests
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | OTP Settings
    |--------------------------------------------------------------------------
    */
    'otp' => [
        // OTP expiration time in minutes
        'expire' => 10,

        // OTP length
        'length' => 6,

        // Allowed channels
        'channels' => ['email', 'sms', 'whatsapp'],

        // Default channel
        'default_channel' => env('OTP_DEFAULT_CHANNEL', 'email'),

        // Rate limiting
        'throttle' => 60, // Seconds between OTP requests

        // SMS Provider (Twilio, Nexmo, etc.)
        'sms' => [
            'driver' => env('SMS_DRIVER', 'twilio'),
            'from' => env('SMS_FROM'),
        ],

        // WhatsApp Provider
        'whatsapp' => [
            'driver' => env('WHATSAPP_DRIVER', 'twilio'),
            'from' => env('WHATSAPP_FROM'),
        ],

        // Email settings
        'email' => [
            'from' => env('OTP_EMAIL_FROM', 'noreply@example.com'),
            'subject' => 'Your Verification Code',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Registration Settings
    |--------------------------------------------------------------------------
    */
    'registration' => [
        'enabled' => env('REGISTRATION_ENABLED', true),
        'email_verification' => env('EMAIL_VERIFICATION', true),
        'auto_login' => env('AUTO_LOGIN_AFTER_REGISTRATION', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Two-Factor Authentication
    |--------------------------------------------------------------------------
    */
    'two_factor' => [
        'enabled' => env('TWO_FACTOR_ENABLED', false),
        'required' => env('TWO_FACTOR_REQUIRED', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Session Settings
    |--------------------------------------------------------------------------
    */
    'session' => [
        'key' => 'auth_user_id',
    ],

    /*
    |--------------------------------------------------------------------------
    | Token Settings (API Authentication)
    |--------------------------------------------------------------------------
    */
    'tokens' => [
        'table' => 'personal_access_tokens',
        'expire' => null, // null = never expire
    ],
];
