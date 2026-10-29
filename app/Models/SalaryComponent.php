<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class SalaryComponent extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'company_id',
        'name',
        'description',
        'code',
        'type',
        'category',
        'calculation_type',
        'calculation_base',
        'default_value',
        'parent_component_id',
        'is_statutory',
        'is_taxable',
        'is_pf_applicable',
        'is_esic_applicable',
        'is_pt_applicable',
        'is_part_of_ctc',
        'show_on_payslip',
        'payslip_order',
        'payment_frequency',
        'unit_type',
        'unit_rate',
        'units_per_period',
        'exempt_limit',
        'is_active',
    ];

    protected $casts = [
        'default_value' => 'decimal:2',
        'unit_rate' => 'decimal:2',
        'units_per_period' => 'decimal:2',
        'exempt_limit' => 'decimal:2',
        'is_statutory' => 'boolean',
        'is_taxable' => 'boolean',
        'is_pf_applicable' => 'boolean',
        'is_esic_applicable' => 'boolean',
        'is_pt_applicable' => 'boolean',
        'is_part_of_ctc' => 'boolean',
        'show_on_payslip' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function parentComponent()
    {
        return $this->belongsTo(self::class, 'parent_component_id');
    }

    public function scopeForCompany($query, $companyId)
    {
        if ($companyId) {
            return $query->where('company_id', $companyId);
        }

        return $query;
    }

    public function scopeAllowances($query)
    {
        return $query->where('category', 'allowance')->where('type', 'earning');
    }
}
