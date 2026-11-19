<?php

return [
    'api' => [
        'base_url' => env('API_BASE_URL', 'http://127.0.0.1:8000/api'),
        'admin_base_url' => env('API_ADMIN_BASE_URL'),
        'customer_base_url' => env('API_CUSTOMER_BASE_URL'),
    ],
    'contact' => [
        'email' => env('CONTACT_EMAIL'),
    ],
];
