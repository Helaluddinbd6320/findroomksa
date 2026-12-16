<?php

return [
    'weights' => [
        'same_area' => 50,
        'adjacent_area' => 30,
        'nearby_area' => 15,
        'budget' => 25,
        'term' => 15,
        'offer_type' => 10,
    ],

    'levels' => ['strong' => 90, 'good' => 70, 'possible' => 40],

    // Needs follow-up: status new/link_sent with no contact for N days
    'follow_up_days' => 3,

    'max_matches_per_request' => 30,

    'term_labels' => [
        'monthly' => 'month',
        'six_months' => '6 months',
        'yearly' => 'year',
    ],

    'whatsapp_message' => 'Hi! A room matching your request is available: {area}, {price} SAR / {term_label}. See details and photos: {site_url}/r/{code}',

    'ai' => [
        'enabled' => env('MATCH_AI_ENABLED', true),
        'key' => env('ANTHROPIC_API_KEY'),
        'model' => env('MATCH_AI_MODEL', 'claude-haiku-5-5'),
        'timeout' => 5,
        'max_per_run' => 8,
    ],
];