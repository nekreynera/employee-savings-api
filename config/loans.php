<?php

return [
    'interest_rates' => [
        'member' => [
            'monthly' => env('LOAN_MEMBER_MONTHLY_INTEREST_RATE', 5),
            'weekly' => env('LOAN_MEMBER_WEEKLY_INTEREST_RATE', 1.25),
        ],

        'non_member' => [
            'monthly' => env('LOAN_NON_MEMBER_MONTHLY_INTEREST_RATE', 8),
            'weekly' => env('LOAN_NON_MEMBER_WEEKLY_INTEREST_RATE', 2),
        ],
    ],
];