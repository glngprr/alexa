<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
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

    'midtrans' => [
        'server_key' => env('MIDTRANS_SERVER_KEY'),
        'client_key' => env('MIDTRANS_CLIENT_KEY'),
        'is_production' => env('MIDTRANS_IS_PRODUCTION', false),
        'snap_url' => env('MIDTRANS_IS_PRODUCTION', false)
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions',
        'snap_js_url' => env('MIDTRANS_IS_PRODUCTION', false)
            ? 'https://app.midtrans.com/snap/snap.js'
            : 'https://app.sandbox.midtrans.com/snap/snap.js',
        'api_url' => env('MIDTRANS_IS_PRODUCTION', false)
            ? 'https://api.midtrans.com/v2'
            : 'https://api.sandbox.midtrans.com/v2',
    ],

    'biteship' => [
        'api_key' => env('BITESHIP_API_KEY'),
        'base_url' => env('BITESHIP_BASE_URL', 'https://api.biteship.com'),
        'webhook_signature_key' => env('BITESHIP_WEBHOOK_SIGNATURE_KEY'),
        'webhook_signature_secret' => env('BITESHIP_WEBHOOK_SIGNATURE_SECRET'),
        'origin' => [
            'contact_name' => env('BITESHIP_ORIGIN_CONTACT_NAME'),
            'contact_phone' => env('BITESHIP_ORIGIN_CONTACT_PHONE'),
            'address' => env('BITESHIP_ORIGIN_ADDRESS'),
            'postal_code' => env('BITESHIP_ORIGIN_POSTAL_CODE'),
        ],
        /*
        | Supported courier & service pairs for admin shipment creation.
        | Administrators can extend or restrict pairs here as needed.
        */
        'couriers' => [
            'jne' => [
                'name' => 'JNE',
                'services' => [
                    'reg' => 'Reguler',
                    'yes' => 'YES (Yakin Esok Sampai)',
                    'oke' => 'OKE (Ongkos Kirim Ekonomis)',
                ],
            ],
            'jnt' => [
                'name' => 'J&T Express',
                'services' => [
                    'ez' => 'EZ (Reguler)',
                ],
            ],
            'sicepat' => [
                'name' => 'SiCepat',
                'services' => [
                    'reg' => 'Reguler',
                    'best' => 'BEST (Besok Sampai Tujuan)',
                ],
            ],
            'anteraja' => [
                'name' => 'AnterAja',
                'services' => [
                    'reg' => 'Reguler',
                    'same_day' => 'Same Day',
                ],
            ],
        ],
    ],

];
