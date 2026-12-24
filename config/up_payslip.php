<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Statutory Form & Financial Year Defaults
    |--------------------------------------------------------------------------
    */
    'default_state' => 'UP',
    'default_form_type' => 'Form IX (Uttar Pradesh)', // or 'Form V (Central)'
    'financial_year_start_month' => 4, // April to March

    /*
    |--------------------------------------------------------------------------
    | Code on Wages: 50% Exclusion Cap Rule
    |--------------------------------------------------------------------------
    | Components listed under 'excluded_components' are excluded from "Wages"
    | only up to 50% of total remuneration. Any excess above 50% is added back
    | into Wages.
    */
    'wages' => [
        'exclusion_cap_ratio' => 0.50,
        'included_components' => [
            'basic',
            'da',
            'special_allowance',
        ],
        'excluded_components' => [
            'hra',
            'conveyance',
            'overtime_amount',
            'bonus',
            'arrears',
            'reimbursements',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Provident Fund (EPF / EPS / EDLI)
    |--------------------------------------------------------------------------
    | Ceiling is Rs 25,000/month from 17 September 2026 (Rs 15,000 before).
    */
    'pf' => [
        'employee_rate' => 0.12,
        'employer_total_rate' => 0.12,
        'eps_rate' => 0.0833,
        'edli_rate' => 0.005,
        'allow_actual_wages' => true,
        'ceilings' => [
            ['effective_from' => '2026-09-17', 'limit' => 25000],
            ['effective_from' => '1900-01-01', 'limit' => 15000],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Employees' State Insurance (ESI)
    |--------------------------------------------------------------------------
    | Contribution Periods: Apr-Sep and Oct-Mar.
    | If covered at start of a contribution period, coverage continues until
    | the end of that contribution period even if wages exceed the threshold.
    */
    'esi' => [
        'employee_rate' => 0.0075,
        'employer_rate' => 0.0325,
        'wage_limit' => 21000,
        'disability_wage_limit' => 25000,
        'daily_wage_exemption_limit' => 176, // Employee share = 0 if avg daily wage <= 176
        'contribution_periods' => [
            'H1' => [4, 5, 6, 7, 8, 9],     // April to September
            'H2' => [10, 11, 12, 1, 2, 3],  // October to March
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Professional Tax (PT) by State
    |--------------------------------------------------------------------------
    | Uttar Pradesh has zero Professional Tax.
    */
    'professional_tax' => [
        'UP' => 0,
        'MH' => 200,
        'KA' => 200,
        'WB' => 200,
    ],

    /*
    |--------------------------------------------------------------------------
    | Rounding Rules
    |--------------------------------------------------------------------------
    | Supported modes: 'nearest' (round half up), 'ceil', 'floor', 'exact' (2 decimals)
    */
    'rounding' => [
        'wages' => 'nearest',
        'pf_employee' => 'nearest',
        'pf_employer_total' => 'nearest',
        'eps' => 'nearest',
        'epf_employer' => 'nearest',
        'edli' => 'nearest',
        'esi_employee' => 'ceil',     // Statutory ESI employee share rounded up to next rupee
        'esi_employer' => 'ceil',     // Statutory ESI employer share rounded up to next rupee
        'net_pay' => 'nearest',
    ],
];
