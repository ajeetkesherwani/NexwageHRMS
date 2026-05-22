<?php

return [

    /*
    | When HR enters CTC, basic salary is prefilled as this percentage of CTC
    | (common India payroll pattern; HR can still edit basic before save).
    */
    'basic_from_ctc_pct' => (float) env('PAYROLL_BASIC_FROM_CTC_PCT', 40),

    /*
    | Late penalty per late attendance (if employee has no LATE_PENALTY salary component).
    */
    'late_penalty_per_occurrence' => (float) env('PAYROLL_LATE_PENALTY_AMOUNT', 0),

    /*
    | Default monthly professional tax when company slabs are missing (India).
    | Configure company-specific slabs under Payroll → PT Slabs for accuracy.
    */
    'default_pt_by_state' => [
        'Maharashtra' => [
            ['from' => 0, 'to' => 7500, 'amount' => 0],
            ['from' => 7501, 'to' => 10000, 'amount' => 175],
            ['from' => 10001, 'to' => null, 'amount' => 200],
        ],
        'Karnataka' => [
            ['from' => 0, 'to' => 15000, 'amount' => 0],
            ['from' => 15001, 'to' => null, 'amount' => 200],
        ],
        'West Bengal' => [
            ['from' => 0, 'to' => 10000, 'amount' => 0],
            ['from' => 10001, 'to' => 15000, 'amount' => 110],
            ['from' => 15001, 'to' => null, 'amount' => 130],
        ],
        'Tamil Nadu' => [
            ['from' => 0, 'to' => 21000, 'amount' => 0],
            ['from' => 21001, 'to' => 30000, 'amount' => 135],
            ['from' => 30001, 'to' => 45000, 'amount' => 315],
            ['from' => 45001, 'to' => null, 'amount' => 690],
        ],
        'Gujarat' => [
            ['from' => 0, 'to' => 5999, 'amount' => 0],
            ['from' => 6000, 'to' => 8999, 'amount' => 80],
            ['from' => 9000, 'to' => 11999, 'amount' => 150],
            ['from' => 12000, 'to' => null, 'amount' => 200],
        ],
        'Andhra Pradesh' => [
            ['from' => 0, 'to' => 15000, 'amount' => 0],
            ['from' => 15001, 'to' => 20000, 'amount' => 150],
            ['from' => 20001, 'to' => null, 'amount' => 200],
        ],
        'Telangana' => [
            ['from' => 0, 'to' => 15000, 'amount' => 0],
            ['from' => 15001, 'to' => 20000, 'amount' => 150],
            ['from' => 20001, 'to' => null, 'amount' => 200],
        ],
        'Madhya Pradesh' => [
            ['from' => 0, 'to' => 18750, 'amount' => 0],
            ['from' => 18751, 'to' => null, 'amount' => 208],
        ],
        'Kerala' => [
            ['from' => 0, 'to' => 11999, 'amount' => 0],
            ['from' => 12000, 'to' => 17999, 'amount' => 120],
            ['from' => 18000, 'to' => 29999, 'amount' => 180],
            ['from' => 30000, 'to' => null, 'amount' => 200],
        ],
        'Uttar Pradesh' => [
            ['from' => 0, 'to' => 10000, 'amount' => 0],
            ['from' => 10001, 'to' => 15000, 'amount' => 0],
            ['from' => 15001, 'to' => null, 'amount' => 200],
        ],
    ],

    'other_deduction_codes' => [
        'UNIFORM_CHARGES',
        'FOOD_RECOVERY',
        'NOTICE_PERIOD_RECOVERY',
    ],

    /*
    | Cities treated as metro for HRA (50% of basic) when employee HRA type is not set.
    */
    'metro_cities' => [
        'Mumbai', 'Delhi', 'New Delhi', 'Kolkata', 'Chennai', 'Bengaluru', 'Bangalore',
        'Hyderabad', 'Pune', 'Ahmedabad', 'Gurugram', 'Gurgaon', 'Noida', 'Faridabad',
    ],
];
