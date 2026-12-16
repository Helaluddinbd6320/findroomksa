<?php

return [
    'name' => env('SITE_NAME', 'Find Room KSA'),
    'url' => env('APP_URL', 'https://findroomksa.com'),
    // Digits only, no plus sign, e.g. 9665XXXXXXXX
    'whatsapp' => env('SITE_WHATSAPP'),
    'per_page' => 10,
    'home_latest' => 12,
    'reports' => [
        'hide_threshold' => 3,  // distinct visitors
        'hide_hours' => 24,
    ],
];