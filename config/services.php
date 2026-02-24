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

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'stripe' => [
        'model'  => 'App\Models\User',
        'key'    => env('STRIPE_API_PUBLIC'),
        'secret' => env('STRIPE_API_SECRET'),
    ],

    'meilisearch' => [
        'enabled' => env('MEILISEARCH_ENABLED', false),
        'host' => env('MEILISEARCH_HOST', 'http://127.0.0.1:7700'),
        'key' => env('MEILISEARCH_KEY', ''),
        'index_name' => env('MEILISEARCH_INDEX_NAME', 'products'),
    ],

    /*
     * Socket server for admin new order alerts (sound + popup).
     * Run: cd socket-server && npm install && npm start
     */
    'socket_server_url' => env('SOCKET_SERVER_URL', 'http://127.0.0.1:3001'),

];
