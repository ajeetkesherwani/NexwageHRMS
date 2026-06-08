<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EmployeeAutomatedPayrollData extends Model
{
    use HasFactory;

    protected $table = 'employee_automated_payroll_data';
    protected $guarded = [];

    protected $casts = [
        'earnings_breakdown' => 'array',
        'deductions_breakdown' => 'array',
        'statutory_breakdown' => 'array',
        'reviewed_at' => 'datetime',
        'declared_at' => 'datetime',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function financialYear()
    {
        return $this->belongsTo(FinancialYear::class);
    }
}
