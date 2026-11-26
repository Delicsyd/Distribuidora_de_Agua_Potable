<?php

return [
    'paypal' => [
        'mode' => env('PAYPAL_MODE', 'sandbox'),
        'client_id' => env('PAYPAL_CLIENT_ID'),
        'client_secret' => env('PAYPAL_CLIENT_SECRET'),
        'base_url' => env('PAYPAL_BASE_URL', 'https://api-m.sandbox.paypal.com'),
        'return_base_url' => env('PAYPAL_RETURN_BASE_URL', 'http://127.0.0.1:8001'),
    ],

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
    'google'=>[
        'client_id'=> env('GOOGLE_CLIENT_ID'),
        'client_secret'=> env('GOOGLE_CLIENT_SECRET'),
        'redirect'=> env('GOOGLE_REDIRECT_URI'),



    ],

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


    'cloudinary' => [
        'cloud_name' => env('CLOUDINARY_CLOUD_NAME'),
        'api_key' => env('CLOUDINARY_API_KEY'),
        'api_secret' => env('CLOUDINARY_API_SECRET'),
    ],

    'geolocalizacion' => [
        'ip' => env('GEOLOCALIZACION_IP'),
    ],
    
    'unsplash' => [
    'access_key' => env('UNSPLASH_ACCESS_KEY'),
],

'api_admin' => [
    'url' => rtrim((string) env(
        'API_ADMIN_URL',
        rtrim((string) env('APP_URL', 'http://127.0.0.1:8000'), '/') . '/api'
    ), '/'),
    'token' => env('API_ADMIN_TOKEN'),
],

];
