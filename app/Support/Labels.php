<?php

namespace App\Support;

final class Labels
{
    public const TERM = ['monthly' => 'Monthly', 'six_months' => '6 months', 'yearly' => 'Yearly'];

    public const OFFER = ['bed_space' => 'Bed space', 'private_room' => 'Private room', 'whole_unit' => 'Whole flat'];

    public const GENDER = ['male' => 'Male', 'female' => 'Female', 'family' => 'Family', 'any' => 'Any'];

    public const BILLING = [
        'included' => 'Included in rent',
        'separate_equal' => 'Separate (split equally)',
        'separate_meter' => 'Separate (by meter)',
        'fixed' => 'Fixed amount',
    ];

    public const REPORT_REASONS = [
        'rented' => 'Already rented',
        'wrong_info' => 'Wrong information',
        'unreachable' => 'Cannot reach the contact',
        'other' => 'Other',
    ];
}