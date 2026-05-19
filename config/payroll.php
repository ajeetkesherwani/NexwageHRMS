<?php

return [

    /*
    | When HR enters CTC, basic salary is prefilled as this percentage of CTC
    | (common India payroll pattern; HR can still edit basic before save).
    */
    'basic_from_ctc_pct' => (float) env('PAYROLL_BASIC_FROM_CTC_PCT', 40),

];
