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

    /*
     * Google AdSense. Ads (and /ads.txt) are only rendered when a publisher ID is set.
     * Each placement uses its own ad unit so it can be reported on separately.
     */
    'adsense' => [
        'client' => env('ADSENSE_CLIENT'), // ca-pub-XXXXXXXXXXXXXXXX
        'placements' => [
            'home_sections' => [
                'slot' => env('ADSENSE_HOME_SECTIONS_SLOT'),
                'layout_key' => env('ADSENSE_HOME_SECTIONS_LAYOUT_KEY'),
                'every' => (int) env('ADSENSE_HOME_SECTIONS_EVERY', 4),
            ],
            'related_articles' => [
                'slot' => env('ADSENSE_RELATED_ARTICLES_SLOT'),
                'layout_key' => env('ADSENSE_RELATED_ARTICLES_LAYOUT_KEY'),
                'every' => (int) env('ADSENSE_RELATED_ARTICLES_EVERY', 4),
            ],
        ],
    ],

    'google_places' => [
        'key' => 'AIzaSyDzfrHsQgpoeSog75-nt6eKDEjNzWy4iJs',
        'default_lat' => 44.4267674, // Bucharest, Romania
        'default_lng' => 26.1025384,
    ],

];
