<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EmployeePreviousEmployerIncome extends Model
{
    use HasFactory;

    protected $fillable = [
        'employee_id',
        'company_name',
        'start_date',
        'end_date',
        'gross_salary',
        'deductions',
        'exemptions',
        'professional_tax',
        'tds_deducted',
        'remarks',
        'document_path',
        'status',
        'hr_remark'
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }
}
