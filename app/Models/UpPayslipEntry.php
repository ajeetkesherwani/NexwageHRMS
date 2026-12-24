<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UpPayslipEntry extends Model
{
    protected $table = 'up_payslip_entries';

    protected $fillable = [
        'company_id', 'employee_id', 'wage_period', 'pay_date', 'days_in_month', 'paid_days', 'lop_days', 'overtime_hours',
        'basic', 'da', 'hra', 'conveyance', 'special_allowance', 'overtime_amount', 'bonus', 'arrears', 'reimbursements',
        'pf_employee', 'vpf', 'esi_employee', 'tds', 'professional_tax', 'labour_welfare_fund', 'loan_advance', 'other_deductions',
        'pf_employer_epf', 'pf_employer_eps', 'pf_employer_edli', 'esi_employer',
        'code_wages', 'gross_earnings', 'total_deductions', 'net_pay', 'show_signature_block',
    ];

    protected $casts = [
        'pay_date' => 'date',
        'show_signature_block' => 'boolean',
    ];

    public function company()
    {
        return $this->belongsTo(UpPayslipCompany::class, 'company_id');
    }

    public function employee()
    {
        return $this->belongsTo(UpPayslipEmployee::class, 'employee_id');
    }
}
