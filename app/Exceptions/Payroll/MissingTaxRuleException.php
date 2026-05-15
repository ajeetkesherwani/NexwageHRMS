<?php

namespace App\Exceptions\Payroll;

use RuntimeException;

class MissingTaxRuleException extends RuntimeException
{
    public function __construct(int $companyId, string $fy, string $key)
    {
        parent::__construct(
            "Tax rule not found: company={$companyId} fy={$fy} key={$key}. Run: php artisan payroll:seed-tax-rules {$companyId}"
        );
    }
}
