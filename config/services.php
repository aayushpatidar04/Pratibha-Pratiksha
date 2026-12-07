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

        /*
        |--------------------------------------------------------------------------
        | WhatsApp Message Templates (defined in config, not .env)
        |--------------------------------------------------------------------------
        |
        | Define every Meta WhatsApp template here by a logical key so new
        | templates can be added without touching .env. Each template needs:
        |
        |   name         - exact template name registered in Meta WhatsApp Manager
        |   language     - language code (e.g. 'hi', 'en_US')
        |   category     - template category (Utility, Authentication, Marketing)
        |   button_url_input - the URL-button input shown to admins (base_url + /{{1}})
        |   body_params  - ordered list of body parameter placeholders
        |   description  - human-readable description for the admin UI
        |
        | The LeaveParentApprovalService references templates by key
        | (e.g. 'leave_parent_approval'), never by raw name.
        */
        'templates' => [

            'leave_parent_approval' => [
                'name' => 'resident_leave_parent_approval',
                'language' => 'hi',
                'category' => 'Utility',
                'button_url_input' => '{{base_url}}/{{1}}',
                'body_params' => [
                    'resident_name',
                    'leave_type',
                    'from_date',
                    'to_date',
                    'destination',
                    'reason',
                ],
                'description' => 'Parent leave approval request with Approve/Reject URL buttons',
            ],

            // Add future templates here without touching .env:
            // 'some_other_template' => [
            //     'name' => '...',
            //     'language' => 'en_US',
            //     'category' => 'Utility',
            //     ...
            // ],
        ],
    ],

];
