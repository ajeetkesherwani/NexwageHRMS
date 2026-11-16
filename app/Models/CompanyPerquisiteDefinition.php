<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CompanyPerquisiteDefinition extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'company_id', 'code', 'name', 'category', 'valuation_method',
        'fixed_amount', 'percentage_base', 'percentage_value',
        'taxable_new_regime', 'taxable_old_regime',
        'show_on_payslip', 'payslip_label', 'is_active',
        'effective_from', 'effective_to',
        'payment_frequency', 'unit_type', 'unit_rate', 'units_per_period', 'exempt_limit',
        'meta',
    ];

    protected $casts = [
        'fixed_amount' => 'decimal:2',
        'percentage_value' => 'decimal:2',
        'unit_rate' => 'decimal:2',
        'units_per_period' => 'decimal:2',
        'exempt_limit' => 'decimal:2',
        'meta' => 'array',
        'taxable_new_regime' => 'boolean',
        'taxable_old_regime' => 'boolean',
        'show_on_payslip' => 'boolean',
        'is_active' => 'boolean',
        'effective_from' => 'date',
        'effective_to' => 'date',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class, 'company_id');
    }
}
