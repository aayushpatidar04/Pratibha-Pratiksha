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
    'razorpay' => [
        'key' => env('RAZORPAY_KEY'),
        'secret' => env('RAZORPAY_SECRET'),
        'registration_fee' => env('REGISTRATION_FEE', 300), // in INR
    ],

    'whatsapp' => [
        'url' => env('WHATSAPP_API_URL'),
        'token' => env('WHATSAPP_API_TOKEN'),
    ],

    'meta_whatsapp' => [
        'provider' => env('WHATSAPP_PROVIDER', 'meta'),

        'graph_url' => env(
            'META_WHATSAPP_GRAPH_URL',
            'https://graph.facebook.com'
        ),

        'graph_api_version' => env(
            'META_WHATSAPP_GRAPH_API_VERSION'
        ),

        'phone_number_id' => env(
            'META_WHATSAPP_PHONE_NUMBER_ID'
        ),

        'access_token' => env(
            'META_WHATSAPP_ACCESS_TOKEN'
        ),

        'template_name' => env(
            'META_WHATSAPP_TEMPLATE_NAME',
            'resident_leave_parent_approval'
        ),

        'template_language' => env(
            'META_WHATSAPP_TEMPLATE_LANGUAGE',
            'hi'
        ),

        // Fixed public base URL used in Meta URL-button templates, e.g.
        // https://pratibha-pratiksha.intouchsoftwaresolution.in/{{1}}.
        'base_url' => env(
            'META_WHATSAPP_BASE_URL',
            'https://pratibha-pratiksha.intouchsoftwaresolution.in'
        ),

        'verify_token' => env(
            'META_WHATSAPP_VERIFY_TOKEN'
        ),

        'app_secret' => env(
            'META_WHATSAPP_APP_SECRET'
        ),
    ],

];
