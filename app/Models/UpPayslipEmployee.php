<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UpPayslipEmployee extends Model
{
    protected $table = 'up_payslip_employees';

    protected $fillable = [
        'company_id', 'employee_code', 'name', 'father_spouse_name', 'designation', 'department',
        'date_of_joining', 'pan', 'uan', 'pf_number', 'esi_number', 'bank_name', 'account_number',
        'is_disabled', 'is_eps_eligible', 'pf_on_actual_wages', 'esi_covered_period',
        'basic_rate', 'da_rate', 'hra_rate', 'conveyance_rate', 'special_allowance_rate',
    ];

    protected $casts = [
        'date_of_joining' => 'date',
        'is_disabled' => 'boolean',
        'is_eps_eligible' => 'boolean',
        'pf_on_actual_wages' => 'boolean',
    ];

    public function company()
    {
        return $this->belongsTo(UpPayslipCompany::class, 'company_id');
    }

    public function maskedPan(): string
    {
        $pan = trim((string) $this->pan);
        if ($pan === '') {
            return '-';
        }
        return str_repeat('*', max(0, strlen($pan) - 4)) . substr($pan, -4);
    }

    public function maskedAccount(): string
    {
        $acc = trim((string) $this->account_number);
        if ($acc === '') {
            return '-';
        }
        return str_repeat('*', max(0, strlen($acc) - 4)) . substr($acc, -4);
    }
}
